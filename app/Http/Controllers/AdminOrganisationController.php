<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use App\Models\Bail;
use App\Models\Bien;
use App\Models\Locataire;
use App\Models\Paiement;
use App\Models\PaiementAbonnement;
use App\Models\Proprietaire;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class AdminOrganisationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        $agences = Agence::withCount(['users', 'proprietaires', 'locataires'])
            ->with(['users' => fn ($query) => $query->latest()->limit(1)])
            ->withCount('paiementsAbonnement as paiements_count')
            ->withSum('paiementsAbonnement as total_paye', 'montant')
            ->withMax('paiementsAbonnement as dernier_paiement_le', 'paye_le')
            ->latest()
            ->get();

        $counts = [
            'tous' => $agences->count(),
            'actif' => $agences->filter(fn (Agence $agence) => $agence->etat() === 'actif')->count(),
            'expire' => $agences->filter(fn (Agence $agence) => $agence->etat() === 'expire')->count(),
            'suspendu' => $agences->filter(fn (Agence $agence) => $agence->etat() === 'suspendu')->count(),
        ];

        $statut = (string) $request->query('statut', 'tous');
        if (! array_key_exists($statut, $counts)) {
            $statut = 'tous';
        }

        if ($statut !== 'tous') {
            $agences = $agences
                ->filter(fn (Agence $agence) => $agence->etat() === $statut)
                ->values();
        }

        return view('admin.organisations.index', [
            'agences' => $agences,
            'statut' => $statut,
            'counts' => $counts,
        ]);
    }

    public function show(Request $request, Agence $agence): View
    {
        $this->authorizeSuperAdmin($request);

        $agence->loadCount(['users', 'proprietaires', 'locataires']);
        $agence->load(['users' => fn ($query) => $query->orderBy('name')]);

        $paiements = $agence->paiementsAbonnement()
            ->with('auteur')
            ->orderByDesc('paye_le')
            ->orderByDesc('id')
            ->get();

        return view('admin.organisations.show', [
            'agence' => $agence,
            'paiements' => $paiements,
            'totalPaye' => (int) $paiements->sum('montant'),
            'biensCount' => Bien::whereHas('proprietaire', fn ($query) => $query->where('agence_id', $agence->id))->count(),
            'modes' => PaiementAbonnement::MODES,
        ]);
    }

    public function renew(Request $request, Agence $agence): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $data = $request->validate([
            'montant' => ['required', 'integer', 'min:1'],
            'duree_mois' => ['required', 'integer', 'in:1,3,6,12'],
            'mode' => ['required', 'in:' . implode(',', array_keys(PaiementAbonnement::MODES))],
            'paye_le' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $today = today();
        $currentExpiry = $agence->abonne_jusqu_au?->copy()->startOfDay();
        $periodeDebut = ($currentExpiry && $currentExpiry->gte($today))
            ? $currentExpiry->copy()->addDay()
            : $today->copy();
        $periodeFin = $periodeDebut->copy()->addMonthsNoOverflow((int) $data['duree_mois'])->subDay();

        DB::transaction(function () use ($agence, $data, $periodeDebut, $periodeFin, $request) {
            $agence->paiementsAbonnement()->create([
                'montant' => $data['montant'],
                'duree_mois' => $data['duree_mois'],
                'mode' => $data['mode'],
                'paye_le' => $data['paye_le'],
                'periode_debut' => $periodeDebut->toDateString(),
                'periode_fin' => $periodeFin->toDateString(),
                'note' => $data['note'] ?? null,
                'enregistre_par' => $request->user()->id,
            ]);

            $agence->update([
                'abonne_jusqu_au' => $periodeFin->toDateString(),
                'statut' => 'actif',
                'suspendu_le' => null,
            ]);
        });

        return redirect()->route('admin.organisations.show', $agence)
            ->with('status', "Paiement enregistré. L'abonnement de {$agence->nom} court jusqu'au {$periodeFin->format('d/m/Y')}.");
    }

    public function suspend(Request $request, Agence $agence): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        if (! $agence->estSuspendue()) {
            $agence->update(['statut' => 'suspendu', 'suspendu_le' => now()]);
        }

        return redirect()->route('admin.organisations.show', $agence)
            ->with('status', "L'organisation {$agence->nom} a été suspendue.");
    }

    public function reactivate(Request $request, Agence $agence): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        if ($agence->estSuspendue()) {
            $agence->update(['statut' => 'actif', 'suspendu_le' => null]);
        }

        return redirect()->route('admin.organisations.show', $agence)
            ->with('status', "L'organisation {$agence->nom} a été réactivée.");
    }

    public function destroy(Request $request, Agence $agence): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        if (! $agence->estExpiree() && ! $agence->estSuspendue()) {
            return redirect()->route('admin.organisations.show', $agence)
                ->with('error', "Impossible de supprimer {$agence->nom} : son abonnement est encore actif. Suspendez l'organisation ou attendez l'échéance.");
        }

        $nom = $agence->nom;

        DB::transaction(function () use ($agence) {
            $proprietaireIds = Proprietaire::where('agence_id', $agence->id)->pluck('id');
            $bienIds = Bien::whereIn('proprietaire_id', $proprietaireIds)->pluck('id');
            $locataireIds = Locataire::where('agence_id', $agence->id)->pluck('id');
            $bailIds = Bail::where(function ($query) use ($bienIds, $locataireIds) {
                $query->whereIn('bien_id', $bienIds)->orWhereIn('locataire_id', $locataireIds);
            })->pluck('id');

            Paiement::whereIn('bail_id', $bailIds)->delete();
            Bail::whereIn('id', $bailIds)->delete();
            Bien::whereIn('id', $bienIds)->delete();
            Locataire::whereIn('id', $locataireIds)->delete();
            Proprietaire::whereIn('id', $proprietaireIds)->delete();
            PaiementAbonnement::where('agence_id', $agence->id)->delete();
            User::where('agence_id', $agence->id)->delete();
            $agence->delete();
        });

        return redirect()->route('admin.organisations.index')
            ->with('status', "L'organisation {$nom} et toutes ses données ont été supprimées.");
    }

    public function update(Request $request, Agence $agence): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $agence->update($request->validate([
            'nom' => ['required', 'string', 'max:150'],
            'telephone' => ['required', 'string', 'max:30'],
            'adresse' => ['nullable', 'string', 'max:255'],
        ]));

        return redirect()->route('admin.organisations.show', $agence)->with('status', 'Informations mises à jour.');
    }

    public function resetPassword(Request $request, Agence $agence): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $gerant = $agence->users()->where('role', 'gerant')->oldest('id')->first();

        if (! $gerant) {
            return back()->with('error', "Cette organisation n'a aucun compte gérant.");
        }

        $motDePasse = Str::password(12);
        $gerant->update(['password' => $motDePasse]);

        return redirect()->route('admin.organisations.show', $agence)
            ->with('status', "Nouveau mot de passe pour {$gerant->email} (affiché une seule fois) : {$motDePasse}");
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorizeSuperAdmin($request);

        $agences = Agence::withCount(['users', 'proprietaires', 'locataires'])->orderBy('nom')->get();

        return response()->streamDownload(function () use ($agences) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF"); // accents lisibles dans Excel
            fputcsv($sortie, ['Nom', 'Type', 'Téléphone', 'Adresse', 'Fin abonnement', 'Statut', 'Utilisateurs', 'Propriétaires', 'Locataires'], ';', '"', '');

            foreach ($agences as $agence) {
                // Empêche qu'une saisie soit interprétée comme formule par le tableur.
                $sur = fn (?string $v) => preg_match('/^[=@\t\r]|^[+-](?![\d ]*$)/', (string) $v) ? "'".$v : $v;

                fputcsv($sortie, [
                    $sur($agence->nom), $agence->type, $sur($agence->telephone), $sur($agence->adresse),
                    $agence->abonne_jusqu_au?->format('d/m/Y'), $agence->etatLibelle(),
                    $agence->users_count, $agence->proprietaires_count, $agence->locataires_count,
                ], ';', '"', '');
            }

            fclose($sortie);
        }, 'organisations_'.now()->format('Y_m_d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function authorizeSuperAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'super_admin', 403);
    }
}
