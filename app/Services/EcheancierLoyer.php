<?php

namespace App\Services;

use App\Models\Bail;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class EcheancierLoyer
{
    /** Le mois de reprise filtre les dettes, pas la période réellement louée. */
    public function periode(Bail $bail, string $mois, int $paye = 0): ?array
    {
        $premier = CarbonImmutable::parse($mois.'-01');
        $dernier = $premier->addMonth()->subDay();
        $debut = $premier->max($bail->date_debut);
        $fin = $bail->date_fin ? $dernier->min($bail->date_fin) : $dernier;
        if ($debut->gt($fin)) {
            return null;
        }

        $jours = $fin->day - $debut->day + 1;
        $du = (int) round($bail->loyer * $jours / $premier->daysInMonth);
        $echeance = $premier->day(max($debut->day, min($fin->day, $bail->jour_echeance)));
        $solde = max(0, $du - $paye);
        $retard = $solde ? max(0, (int) $echeance->diffInDays(today(), false)) : 0;
        $etat = match (true) {
            ! $solde => 'Soldé',
            $retard > 0 => 'En retard',
            $echeance->isToday() => 'Exigible aujourd’hui',
            default => 'À venir',
        };

        return compact('mois', 'debut', 'fin', 'du', 'paye', 'solde', 'echeance', 'retard', 'etat');
    }

    /** Arriérés jusqu’au mois sélectionné inclus, nets de tous les versements reçus. */
    public function bilan(Portefeuille $portefeuille, string $mois): array
    {
        $baux = $portefeuille->baux()->with(['bien', 'locataire', 'paiements' => fn ($q) => $q
            ->select('id', 'bail_id', 'mois', 'montant')->where('mois', '<', CarbonImmutable::parse($mois.'-01')->addMonth()->toDateString())])
            ->get();
        $reprises = $baux->whereNull('premier_mois_suivi');
        $lignes = collect();
        foreach ($baux->whereNotNull('premier_mois_suivi') as $bail) {
            $ligne = $this->ligne($bail, $mois);
            if ($ligne) {
                $lignes->push($ligne);
            }
        }

        return [
            'lignes' => $lignes->sortByDesc('arrieres'),
            'reprises' => $reprises,
            'totalRetard' => $lignes->sum('arrieres'),
            'totalMois' => $lignes->sum('courant.solde'),
            'enRetard' => $lignes->where('arrieres', '>', 0)->count(),
        ];
    }

    private function ligne(Bail $bail, string $mois): ?array
    {
        $sommes = $bail->paiements->groupBy(fn ($p) => substr($p->mois, 0, 7))
            ->map(fn (Collection $groupe) => $groupe->sum('montant'));
        $limite = $bail->date_fin ? min($mois, substr($bail->date_fin, 0, 7)) : $mois;
        $arrieres = 0;
        $ancien = $courant = null;
        for ($date = CarbonImmutable::parse($bail->premier_mois_suivi)->startOfMonth(); $date->format('Y-m') <= $limite; $date = $date->addMonth()) {
            $cle = $date->format('Y-m');
            $periode = $this->periode($bail, $cle, $sommes->get($cle, 0));
            if ($cle === $mois) {
                $courant = $periode;
            }
            if ($periode && $periode['retard'] > 0) {
                $arrieres += $periode['solde'];
                $ancien ??= $periode;
            }
        }

        return $ancien || $courant ? compact('bail', 'courant', 'arrieres', 'ancien') : null;
    }
}