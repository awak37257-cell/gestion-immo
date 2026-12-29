<?php

namespace App\Services;

use App\Models\Agence;
use App\Models\PaiementAbonnement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AgregateurPaiement
{
    public const MODES_EN_LIGNE = [
        'wave' => 'Wave',
        'orange_money' => 'Orange Money',
        'mtn_money' => 'MTN Money',
    ];

    /**
     * Initie un paiement d'abonnement auprès de l'agrégateur configuré (sandbox par défaut).
     */
    public function initier(Agence $agence, string $formule, int $dureeMois, string $mode, User $user): array
    {
        $info = Agence::FORMULES[$formule] ?? throw new \InvalidArgumentException('Formule invalide.');
        $montant = $info['prix'] * $dureeMois;
        $reference = 'IMM-'.strtoupper(Str::random(12));
        $driver = config('services.paiement.driver', 'sandbox');

        $debut = $agence->abonne_jusqu_au && $agence->abonne_jusqu_au->copy()->startOfDay()->gte(today())
            ? $agence->abonne_jusqu_au->copy()->addDay()
            : today();
        $fin = $debut->copy()->addMonths($dureeMois)->subDay();

        $paiement = PaiementAbonnement::create([
            'agence_id' => $agence->id,
            'formule' => $formule,
            'montant' => $montant,
            'duree_mois' => $dureeMois,
            'mode' => $mode,
            'reference' => $reference,
            'statut' => 'en_attente',
            'provider' => $driver,
            'paye_le' => today(),
            'periode_debut' => $debut,
            'periode_fin' => $fin,
            'note' => "Paiement en ligne ({$info['nom']})",
            'enregistre_par' => $user->id,
        ]);

        if ($driver !== 'sandbox' && config('services.paiement.api_url')) {
            $response = Http::withToken((string) config('services.paiement.api_key'))
                ->post((string) config('services.paiement.api_url'), [
                    'reference' => $reference,
                    'amount' => $montant,
                    'currency' => 'XOF',
                    'channel' => $mode,
                    'customer_phone' => $agence->telephone,
                    'notify_url' => route('webhooks.abonnement'),
                    'return_url' => route('abonnement.index'),
                ]);

            if ($response->successful() && $response->json('payment_url')) {
                return ['paiement' => $paiement, 'checkout_url' => $response->json('payment_url')];
            }
        }

        return [
            'paiement' => $paiement,
            'checkout_url' => route('abonnement.checkout', $reference),
        ];
    }

    /**
     * Confirme ou rejette un paiement (idempotent) et prolonge l'abonnement de l'agence.
     */
    public function traiterCallback(string $reference, string $statut): ?PaiementAbonnement
    {
        return DB::transaction(function () use ($reference, $statut) {
            $paiement = PaiementAbonnement::where('reference', $reference)->lockForUpdate()->first();
            if (! $paiement) {
                return null;
            }

            if ($paiement->statut === 'valide') {
                return $paiement;
            }

            if ($statut !== 'valide') {
                $paiement->update(['statut' => 'echoue']);

                return $paiement;
            }

            $agence = Agence::whereKey($paiement->agence_id)->lockForUpdate()->firstOrFail();
            $debut = $agence->abonne_jusqu_au && $agence->abonne_jusqu_au->copy()->startOfDay()->gte(today())
                ? $agence->abonne_jusqu_au->copy()->addDay()
                : today();
            $fin = $debut->copy()->addMonths($paiement->duree_mois)->subDay();

            $paiement->update([
                'statut' => 'valide',
                'paye_le' => today(),
                'periode_debut' => $debut,
                'periode_fin' => $fin,
            ]);

            $agence->update([
                'formule' => $paiement->formule ?: $agence->formule,
                'abonne_jusqu_au' => $fin,
                'statut' => 'actif',
                'suspendu_le' => null,
            ]);

            return $paiement;
        }, 3);
    }
}
