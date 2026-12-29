<?php

namespace App\Http\Controllers;

use App\Models\JournalActivite;
use App\Models\Locataire;
use App\Models\Proprietaire;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class EquipeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->role === 'gerant', 403);
        $agence = $user->agence;

        $agents = $agence->users()
            ->where('role', 'agent')
            ->latest('id')
            ->get();

        $accesLecture = $agence->users()
            ->whereIn('role', ['locataire', 'proprietaire'])
            ->latest('id')
            ->get();

        return view('equipe.index', [
            'agence' => $agence,
            'agents' => $agents,
            'accesLecture' => $accesLecture,
            'locataires' => Locataire::where('agence_id', $agence->id)->orderBy('nom')->get(),
            'proprietaires' => Proprietaire::where('agence_id', $agence->id)->orderBy('nom')->get(),
            'droitsDisponibles' => User::DROITS,
            'peutAjouter' => $agence->peutAjouterUtilisateur(),
            'maxUtilisateurs' => $agence->formuleInfo()['max_utilisateurs'],
            'nbUtilisateurs' => $agence->nombreUtilisateurs(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'gerant', 403);
        $agence = $user->agence;

        if (! $agence->peutAjouterUtilisateur()) {
            $max = $agence->formuleInfo()['max_utilisateurs'];

            return back()
                ->withErrors(['limite' => "Limite atteinte : votre formule {$agence->formuleInfo()['nom']} est limitée à {$max} utilisateurs."])
                ->withInput();
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'droits' => ['nullable', 'array'],
        ]);

        $agent = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'agence_id' => $agence->id,
            'proprietaire_id' => $agence->type === 'proprietaire' ? $user->proprietaire_id : null,
            'role' => 'agent',
            'droits' => $this->normaliserDroits($data['droits'] ?? []),
            'actif' => true,
        ]);

        JournalActivite::enregistrer(
            $agence->id,
            $user->id,
            'agent.cree',
            'User',
            $agent->id,
            "Création du compte agent {$agent->name}"
        );

        return redirect()->route('equipe.index')
            ->with('status', 'Le compte agent a été créé.');
    }

    public function update(Request $request, User $agent): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'gerant' && $agent->agence_id === $user->agence_id && $agent->role === 'agent', 403);

        $data = $request->validate([
            'droits' => ['nullable', 'array'],
            'actif' => ['nullable', 'boolean'],
        ]);

        $agent->update([
            'droits' => $this->normaliserDroits($data['droits'] ?? []),
            'actif' => $request->boolean('actif'),
        ]);

        JournalActivite::enregistrer(
            $user->agence_id,
            $user->id,
            'agent.modifie',
            'User',
            $agent->id,
            "Mise à jour des droits de l'agent {$agent->name}"
        );

        return redirect()->route('equipe.index')
            ->with('status', "Les droits de {$agent->name} ont été mis à jour.");
    }

    public function destroy(Request $request, User $agent): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'gerant' && $agent->agence_id === $user->agence_id && $agent->role === 'agent', 403);

        $nom = $agent->name;
        $id = $agent->id;
        $agent->delete();

        JournalActivite::enregistrer(
            $user->agence_id,
            $user->id,
            'agent.supprime',
            'User',
            $id,
            "Suppression du compte agent {$nom}"
        );

        return redirect()->route('equipe.index')
            ->with('status', "Le compte de {$nom} a été supprimé.");
    }

    public function storeLectureSeule(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'gerant', 403);
        $agence = $user->agence;

        $data = $request->validate([
            'type_acces' => ['required', Rule::in(['locataire', 'proprietaire'])],
            'cible_id' => ['required', 'integer'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
        ]);

        if ($data['type_acces'] === 'locataire') {
            $cible = Locataire::where('agence_id', $agence->id)->findOrFail($data['cible_id']);
            $compte = User::create([
                'name' => $cible->nom,
                'email' => $data['email'],
                'password' => $data['password'],
                'agence_id' => $agence->id,
                'locataire_id' => $cible->id,
                'role' => 'locataire',
                'actif' => true,
            ]);
        } else {
            $cible = Proprietaire::where('agence_id', $agence->id)->findOrFail($data['cible_id']);
            $compte = User::create([
                'name' => $cible->nom,
                'email' => $data['email'],
                'password' => $data['password'],
                'agence_id' => $agence->id,
                'proprietaire_id' => $cible->id,
                'role' => 'proprietaire',
                'actif' => true,
            ]);
        }

        JournalActivite::enregistrer(
            $agence->id,
            $user->id,
            'acces_lecture.cree',
            'User',
            $compte->id,
            "Création d'un accès lecture seule ({$data['type_acces']}) pour {$cible->nom}"
        );

        return redirect()->route('equipe.index')
            ->with('status', "L'accès lecture seule pour {$cible->nom} a été créé.");
    }

    private function normaliserDroits(array $droitsCoches): array
    {
        $resultat = [];
        foreach (array_keys(User::DROITS) as $cle) {
            $resultat[$cle] = in_array($cle, $droitsCoches, true) || ! empty($droitsCoches[$cle]);
        }

        return $resultat;
    }
}
