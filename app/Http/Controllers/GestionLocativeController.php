<?php

namespace App\Http\Controllers;

use App\Models\Bail;
use App\Models\JournalActivite;
use App\Models\Locataire;
use App\Models\Paiement;
use App\Models\Proprietaire;
use App\Models\User;
use App\Services\EcheancierLoyer;
use App\Services\Portefeuille;
use App\Models\Ensemble;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GestionLocativeController extends Controller
{
    public const TITRES = [
        'proprietaires' => 'Propriétaires', 'locataires' => 'Locataires',
        'contrats' => 'Contrats de bail', 'paiements' => 'Encaissements de loyer',
    ];

    private function requete(Portefeuille $p, string $module): Builder
    {
        abort_if($p->ownerId && $module === 'proprietaires', 403);

        return match ($module) {
            'proprietaires' => $p->proprietaires(),
'locataires' => $p->locataires()->with('baux.bien'),            'contrats' => $p->baux()->with(['bien', 'locataire']),
            'paiements' => $p->paiements()->with(['bail.bien', 'bail.locataire', 'user']),
'biens' => $p->biens()->with(['proprietaire', 'baux']),        };
    }

    public function index(Portefeuille $p, string $module): View
{
    $query = $this->requete($p, $module);
    if ($module === 'paiements') {
        $query->latest('paye_le');
    }

    if ($module === 'biens') {
    $query->where('ensemble_id', request()->integer('ensemble') ?: null)->oldest('id');
}
  $ensembles = $module === 'biens' && ! request()->integer('ensemble')
    ? Ensemble::whereIn('proprietaire_id', $p->proprietaires()->select('id'))
        ->withCount(['biens', 'biens as libres_count' => fn ($q) => $q->libre()])
        ->with('proprietaire')->withMin('biens', 'loyer')->withMax('biens', 'loyer')
        ->orderBy('nom')->get()
    : collect();

    return view('module', [
        'module' => $module, 'title' => self::TITRES[$module] ?? 'Biens immobiliers',
        'rows' => $query->latest('id')->get(), 'gerant' => $p->user->role === 'gerant',
        'ensembles' => $ensembles,
    ]);
}

    private function autoriser(Portefeuille $p, string $module, ?int $id): void
    {
        $user = $p->user;
        $autorise = match (true) {
            $user->role === 'gerant' => true,
            $module === 'paiements' && $id === null => $user->aDroit('encaisser_loyers'),
            $module === 'locataires' => $user->aDroit('gerer_locataires'),
            $module === 'contrats' => $user->aDroit('gerer_contrats'),
            default => false,
        };
        abort_unless($autorise, 403);
        abort_if($p->ownerId && $module === 'proprietaires', 403);
    }
    private function locataire(Request $request, Portefeuille $p, EcheancierLoyer $calcul, ?Locataire $record): void
{
    $locataire = $this->contact($request, $p, 'locataires', $record);

    if ($record || ! $request->filled('bien_id')) {
        return;
    }

    abort_unless($p->user->role === 'gerant' || $p->user->aDroit('gerer_contrats'), 403);
    $request->merge(['locataire_id' => $locataire->id]);
    $this->contrat($request, $p, $calcul, new Bail);
}

    public function form(Portefeuille $p, string $module, ?int $id = null): View
    {
        $this->autoriser($p, $module, $id);
        $record = $id !== null ? $this->requete($p, $module)->findOrFail($id) : null;
        $options = match ($module) {
            'contrats' => ['biens' => $p->biens()->orderBy('libelle')->get(), 'locataires' => $p->locataires()->orderBy('nom')->get()],
            'paiements' => ['baux' => $p->baux()->with(['bien', 'locataire'])->latest('date_debut')->get()],
            'locataires' => ['libres' => ! $id && ($p->user->role === 'gerant' || $p->user->aDroit('gerer_contrats'))
    ? $p->biens()->libre()->orderBy('id')->get() : collect()],
            default => [],
        };

        return view('location.form', compact('module', 'record') + $options + ['title' => self::TITRES[$module]]);
    }

    public function save(Request $request, Portefeuille $p, EcheancierLoyer $calcul, string $module, ?int $id = null): RedirectResponse
    {
        $this->autoriser($p, $module, $id);
        DB::transaction(function () use ($request, $p, $calcul, $module, $id) {
            $record = $id !== null ? $this->requete($p, $module)->lockForUpdate()->findOrFail($id) : null;
            match ($module) {
'proprietaires' => $this->contact($request, $p, $module, $record),
'locataires' => $this->locataire($request, $p, $calcul, $record),                
'contrats' => $this->contrat($request, $p, $calcul, $record ?? new Bail),
                'paiements' => $this->encaisser($request, $p, $calcul, $record ?? new Paiement),
            };
        }, 3);

        return redirect('/'.$module)->with('status', 'Enregistrement effectué.');
    }

    private function contact(Request $request, Portefeuille $p, string $module, Locataire|Proprietaire|null $record): Locataire|Proprietaire
    {
        $locataire = $module === 'locataires';
        $data = $request->validate([
            'nom' => 'required|string|max:150', 'telephone' => 'required|string|max:30',
        ] + ($locataire ? ['email' => 'nullable|email|max:255'] : ['taux_commission' => 'required|decimal:0,2|between:0,100']));
        if (! $record) {
            $record = $locataire ? new Locataire(['proprietaire_id' => $p->ownerId]) : new Proprietaire;
            $record->agence_id = $p->user->agence_id;
        } elseif ($locataire && $p->ownerId) {
            abort_if($record->baux()->whereHas('bien', fn ($q) => $q->where('proprietaire_id', '!=', $p->ownerId))->exists(), 403);
        }
        $estNouveau = ! $record->exists;
        $record->fill($data)->save();
        $type = $locataire ? 'locataire' : 'proprietaire';
        JournalActivite::enregistrer(
            $p->user->agence_id,
            $p->user->id,
            $type.'.'.($estNouveau ? 'cree' : 'modifie'),
            $locataire ? 'Locataire' : 'Proprietaire',
            $record->id,
            ($estNouveau ? 'Création' : 'Modification')." {$type} : {$record->nom}"
        );
            return $record;

    }

    private function contrat(Request $request, Portefeuille $p, EcheancierLoyer $calcul, Bail $bail): void
    {
        $data = $request->validate([
            'bien_id' => 'required|integer', 'locataire_id' => 'required|integer',
            'loyer' => 'required|integer|between:1,4294967295', 'caution' => 'required|integer|between:0,4294967295',
            'date_debut' => 'required|date_format:Y-m-d|after_or_equal:1900-01-01',
            'date_fin' => 'nullable|date_format:Y-m-d|after_or_equal:date_debut',
            'jour_echeance' => 'required|integer|between:1,31',
            'premier_mois_suivi' => [$bail->exists ? 'required' : 'nullable', 'date_format:Y-m'],
        ]);
        $p->biens()->lockForUpdate()->findOrFail($data['bien_id']);
        $p->locataires()->lockForUpdate()->findOrFail($data['locataire_id']);
        $data['date_fin'] ??= null;
        $data['premier_mois_suivi'] = ($data['premier_mois_suivi'] ?? substr($data['date_debut'], 0, 7)).'-01';
        if ($data['premier_mois_suivi'] < substr($data['date_debut'], 0, 7).'-01' || ($data['date_fin'] && $data['premier_mois_suivi'] > $data['date_fin'])) {
            throw ValidationException::withMessages(['premier_mois_suivi' => 'Le premier mois de suivi doit appartenir au bail.']);
        }
        $conflit = Bail::where('bien_id', $data['bien_id'])->when($bail->exists, fn ($q) => $q->whereKeyNot($bail->id))
            ->where('date_debut', '<=', $data['date_fin'] ?? '9999-12-31')
            ->where(fn ($q) => $q->whereNull('date_fin')->orWhere('date_fin', '>=', $data['date_debut']))
            ->lockForUpdate()->first();
        if ($conflit) {
            throw ValidationException::withMessages(['bien_id' => 'Un autre bail couvre déjà ce bien sur cette période.']);
        }
        $bail->fill($data);
        if ($bail->exists && $bail->isDirty(['bien_id', 'locataire_id', 'loyer', 'date_debut', 'date_fin'])) {
            $ancien = new Bail($bail->getOriginal());
            foreach ($bail->paiements()->get()->groupBy(fn ($v) => substr($v->mois, 0, 7)) as $mois => $versements) {
                $avant = $calcul->periode($ancien, $mois);
                $apres = $calcul->periode($bail, $mois);
                if ($bail->isDirty(['bien_id', 'locataire_id', 'loyer']) || ! $apres || ! $avant || $avant['debut'] != $apres['debut'] || $avant['fin'] != $apres['fin']) {
                    throw ValidationException::withMessages(['contrat' => 'Cette modification changerait un mois déjà encaissé.']);
                }
            }
        }
        $estNouveau = ! $bail->exists;
        $bail->save();
        JournalActivite::enregistrer(
            $p->user->agence_id,
            $p->user->id,
            'contrat.'.($estNouveau ? 'cree' : 'modifie'),
            'Bail',
            $bail->id,
            ($estNouveau ? 'Création' : 'Modification')." contrat #{$bail->id} (loyer {$bail->loyer} FCFA)"
        );
    }

    private function encaisser(Request $request, Portefeuille $p, EcheancierLoyer $calcul, Paiement $paiement): void
    {
        $data = $request->validate([
            'bail_id' => 'required|integer', 'mois' => 'required|date_format:Y-m',
            'montant' => 'required|integer|between:1,4294967295', 'mode' => ['required', Rule::in(array_keys(Paiement::MODES))],
            'paye_le' => 'required|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:today',
        ]);
        $bail = $p->baux()->lockForUpdate()->findOrFail($data['bail_id']);
        $mois = $data['mois'];
        $periode = $calcul->periode($bail, $mois);
        if (! $periode) {
            throw ValidationException::withMessages(['mois' => 'Ce mois est en dehors du bail.']);
        }
        $dejaPaye = $bail->paiements()->whereBetween('mois', [$mois.'-01', $periode['fin']->endOfMonth()->toDateString()])
            ->when($paiement->exists, fn ($q) => $q->whereKeyNot($paiement->id))->lockForUpdate()->get()->sum('montant');
        if ($dejaPaye + $data['montant'] > $periode['du']) {
            $solde = max(0, $periode['du'] - $dejaPaye);
            throw ValidationException::withMessages(['montant' => "Le solde à encaisser est de {$solde} FCFA."]);
        }
        if (! $paiement->exists || $paiement->bail_id != $bail->id) {
            $paiement->taux_commission = $bail->bien->proprietaire->taux_commission;
            $paiement->taux_estime = false;
        }
        if (! $paiement->exists) {
            $paiement->user_id = $p->user->id;
        } else {
            $paiement->revision++;
        }
        $estNouveau = ! $paiement->exists;
        $data['mois'] = $mois.'-01';
        $paiement->fill($data)->save();
        JournalActivite::enregistrer(
            $p->user->agence_id,
            $p->user->id,
            'paiement.'.($estNouveau ? 'encaisse' : 'modifie'),
            'Paiement',
            $paiement->id,
            ($estNouveau ? 'Encaissement' : 'Modification encaissement')." de {$paiement->montant} FCFA ({$paiement->mode}) pour le bail #{$paiement->bail_id}",
            ['montant' => $paiement->montant, 'mode' => $paiement->mode, 'mois' => $mois]
        );
    }

    public function destroy(Portefeuille $p, string $module, int $id): RedirectResponse
    {
        $this->autoriser($p, $module, $id);
        DB::transaction(function () use ($p, $module, $id) {
            $record = $this->requete($p, $module)->lockForUpdate()->findOrFail($id);
            $lie = match ($module) {
                'proprietaires' => $record->biens()->exists() || User::where('proprietaire_id', $id)->exists() || Locataire::where('proprietaire_id', $id)->exists(),
                'locataires' => $record->baux()->exists(),
                'contrats' => $record->paiements()->exists(),
                'paiements' => false,
            };
            if ($lie) {
                throw ValidationException::withMessages(['suppression' => 'Suppression impossible : ce dossier est encore lié à d’autres enregistrements.']);
            }
            if ($module === 'paiements') {
                $p->baux()->lockForUpdate()->findOrFail($record->bail_id);
            }
            $donnees = $module === 'paiements' ? ['montant' => $record->montant, 'bail_id' => $record->bail_id] : [];
            $cibleId = $record->id;
            $record->delete();
            JournalActivite::enregistrer(
                $p->user->agence_id,
                $p->user->id,
                "{$module}.supprime",
                ucfirst($module),
                $cibleId,
                "Suppression dans {$module} (#{$cibleId})".($module === 'paiements' ? " — {$donnees['montant']} FCFA" : ''),
                $donnees
            );
        }, 3);

        return redirect('/'.$module)->with('status', 'Suppression effectuée.');
    }
}