<?php

namespace App\Http\Controllers;

use App\Models\Bail;
use App\Models\Bien;
use App\Models\JournalActivite;
use App\Models\Locataire;
use App\Models\Paiement;
use App\Models\Proprietaire;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Models\Ensemble;
use App\Services\Portefeuille;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->role === 'super_admin') {
            return redirect()->route('admin.index');
        }
        $agenceId = $user->agence_id;
        $isOwner = $user->agence->type === 'proprietaire';
        $ownerId = $user->proprietaire_id;

        $proprietaires = $isOwner ? 1 : Proprietaire::where('agence_id', $agenceId)->count();
        $locatairesQuery = Locataire::where('agence_id', $agenceId);
        $biensQuery = Bien::whereHas('proprietaire', fn ($q) => $q->where('agence_id', $agenceId));
        $bauxQuery = Bail::whereHas('bien.proprietaire', fn ($q) => $q->where('agence_id', $agenceId));
        $paiementsQuery = Paiement::whereHas('bail.bien.proprietaire', fn ($q) => $q->where('agence_id', $agenceId));

        if ($isOwner) {
            $locatairesQuery->whereHas('baux.bien', fn ($q) => $q->where('proprietaire_id', $ownerId));
            $biensQuery->where('proprietaire_id', $ownerId);
            $bauxQuery->whereHas('bien', fn ($q) => $q->where('proprietaire_id', $ownerId));
            $paiementsQuery->whereHas('bail.bien', fn ($q) => $q->where('proprietaire_id', $ownerId));
        }

        $recentBaux = (clone $bauxQuery)
            ->with(['bien', 'locataire'])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'proprietaires',
            'recentBaux',
            'isOwner'
        ) + [
            'locataires' => $locatairesQuery->count(),
            'biens' => $biensQuery->count(),
            'baux' => $bauxQuery->count(),
            'paiements' => $paiementsQuery->count(),
        ]);
    }

    public function module(Request $request, string $module)
    {
        $user = $request->user();
        $agenceId = $user->agence_id;
        $isOwner = $user->agence->type === 'proprietaire';
        $ownerId = $user->proprietaire_id;

        if ($isOwner && $module === 'proprietaires') {
            abort(403, 'Cette section est réservée aux agences.');
        }

        $titles = [
            'proprietaires' => 'Propriétaires',
            'locataires' => 'Locataires',
            'biens' => 'Biens immobiliers',
            'contrats' => 'Contrats de bail',
            'paiements' => 'Paiements',
        ];

        $locatairesQuery = Locataire::where('agence_id', $agenceId);
        $biensQuery = Bien::with('proprietaire')->whereHas('proprietaire', fn ($q) => $q->where('agence_id', $agenceId));
        $bauxQuery = Bail::with(['bien', 'locataire'])->whereHas('bien.proprietaire', fn ($q) => $q->where('agence_id', $agenceId));
        $paiementsQuery = Paiement::with(['bail.bien', 'bail.locataire'])->whereHas('bail.bien.proprietaire', fn ($q) => $q->where('agence_id', $agenceId));

        if ($isOwner) {
            $locatairesQuery->whereHas('baux.bien', fn ($q) => $q->where('proprietaire_id', $ownerId));
            $biensQuery->where('proprietaire_id', $ownerId);
            $bauxQuery->whereHas('bien', fn ($q) => $q->where('proprietaire_id', $ownerId));
            $paiementsQuery->whereHas('bail.bien', fn ($q) => $q->where('proprietaire_id', $ownerId));
        }

        $rows = match ($module) {
            'proprietaires' => Proprietaire::where('agence_id', $agenceId)->latest()->get(),
            'locataires' => $locatairesQuery->latest()->get(),
            'biens' => $biensQuery->latest()->get(),
            'contrats' => $bauxQuery->latest()->get(),
            'paiements' => $paiementsQuery->latest()->get(),
        };

        return view('module', [
            'module' => $module,
            'title' => $titles[$module],
            'rows' => $rows,
        ]);
    }

    public function storeBien(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->aDroit('gerer_biens'), 403);
        $agence = $user->agence;

      $structure = $request->validate([
        'loyers' => ['nullable', 'array', 'max:100'],
'loyers.*' => ['nullable', 'integer', 'min:0'],
    'type' => ['nullable', 'in:maison,immeuble,cour'],
    'nombre_portes' => ['required_if:type,immeuble,cour', 'nullable', 'integer', 'between:1,100'],
]);
$type = $structure['type'] ?? 'maison';
$portes = $type === 'maison' ? 1 : (int) $structure['nombre_portes'];
$maximum = $agence->formuleInfo()['max_biens'];

if ($maximum !== null && $agence->nombreBiens() + $portes > $maximum) {
    return back()
        ->withErrors(['limite' => "Limite atteinte : votre formule est limitée à {$maximum} biens (chaque porte compte)."])
        ->withInput();
}
        $data = $request->validate([
            'libelle' => ['required', 'string', 'max:150'],
            'quartier' => ['required', 'string', 'max:150'],
            'loyer' => ['required', 'integer', 'min:0'],
            'proprietaire_id' => ['nullable', 'integer'],
        ]);

        if ($agence->type === 'proprietaire') {
            $ownerId = $user->proprietaire_id;
        } else {
            $owner = Proprietaire::where('agence_id', $agence->id)
                ->find($request->integer('proprietaire_id'));
            abort_if(! $owner, 422, 'Le propriétaire sélectionné est invalide.');
            $ownerId = $owner->id;
        }

       $bien = DB::transaction(function () use ($data, $ownerId, $type, $portes, $structure) {
    $commun = ['proprietaire_id' => $ownerId, 'quartier' => $data['quartier'], 'loyer' => $data['loyer']];

    if ($type === 'maison') {
        return Bien::create($commun + ['libelle' => $data['libelle']]);
    }

    $ensemble = Ensemble::create(['proprietaire_id' => $ownerId, 'type' => $type,
        'nom' => $data['libelle'], 'quartier' => $data['quartier']]);

    foreach (range(1, $portes) as $numero) {
       $porte = Bien::create(['loyer' => $structure['loyers'][$numero] ?? $data['loyer']] + $commun + [
    'ensemble_id' => $ensemble->id,
    'libelle' => "{$ensemble->nom} – Porte {$numero}",
]);
    }

    return $porte;
});

        JournalActivite::enregistrer(
            $agence->id,
            $user->id,
            'bien.cree',
            'Bien',
            $bien->id,
            "Création du bien {$bien->libelle} ({$bien->quartier})",
            ['loyer' => $bien->loyer]
        );

        return redirect()->route('module', ['module' => 'biens'])
            ->with('status', 'Le bien a été ajouté.');
    }

    public function updateBien(Request $request, Portefeuille $p, int $id): RedirectResponse
{
    abort_unless($request->user()->aDroit('gerer_biens'), 403);

    $p->biens()->findOrfail($id)->update($request->validate([
        'libelle' => ['required', 'string', 'max:150'],
        'loyer' => ['required', 'integer', 'min:0'],
    ]));

    return redirect('/biens')->with('status', 'Bien mis à jour.');
}
    public function settings(Request $request): View
    {
        return view('settings', [
            'agence' => $request->user()->agence,
            'user' => $request->user(),
        ]);
    }

    public function changeType(Request $request): RedirectResponse
    {
        $request->validate(['type' => ['required', 'in:agence,proprietaire']]);

        $user = $request->user();
        abort_unless($user->role === 'gerant', 403);

        $agence = $user->agence;
        $agence->update(['type' => $request->string('type')->toString()]);

        if ($agence->type === 'proprietaire' && ! $user->proprietaire_id) {
            $proprietaire = $agence->proprietaires()->create([
                'nom' => $user->name,
                'telephone' => $agence->telephone,
                'taux_commission' => 0,
            ]);
            $user->update(['proprietaire_id' => $proprietaire->id]);
        }

        return redirect()->route('settings')
            ->with('status', 'Le type de compte a été mis à jour.');
    }
}
