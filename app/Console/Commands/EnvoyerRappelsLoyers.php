<?php

namespace App\Console\Commands;

use App\Models\Agence;
use App\Models\Bail;
use App\Models\RappelLoyer;
use App\Services\EcheancierLoyer;
use App\Services\NotificationClient;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class EnvoyerRappelsLoyers extends Command
{
    protected $signature = 'loyers:envoyer-rappels {--canal=whatsapp : sms ou whatsapp}';

    protected $description = 'Envoie automatiquement les rappels de loyer par SMS ou WhatsApp aux locataires en retard ou exigibles.';

    public function handle(EcheancierLoyer $calcul, NotificationClient $client): int
    {
        $canal = in_array($this->option('canal'), ['sms', 'whatsapp'], true)
            ? $this->option('canal')
            : 'whatsapp';

        $mois = today()->format('Y-m');
        $envoyes = 0;

        $agences = Agence::where('statut', 'actif')
            ->whereDate('abonne_jusqu_au', '>=', today())
            ->get();

        foreach ($agences as $agence) {
            $baux = Bail::with(['bien', 'locataire', 'paiements' => fn ($q) => $q->where('mois', $mois.'-01')])
                ->whereNotNull('premier_mois_suivi')
                ->whereHas('locataire', fn ($q) => $q->where('agence_id', $agence->id))
                ->get();

            foreach ($baux as $bail) {
                $paye = (int) $bail->paiements->sum('montant');
                $periode = $calcul->periode($bail, $mois, $paye);
                if (! $periode || $periode['solde'] <= 0) {
                    continue;
                }
                if (! in_array($periode['etat'], ['En retard', 'Exigible aujourd’hui'], true)) {
                    continue;
                }

                $dejaEnvoye = RappelLoyer::where('bail_id', $bail->id)
                    ->where('mois', $mois)
                    ->where('canal', $canal)
                    ->exists();

                if ($dejaEnvoye || ! $bail->locataire?->telephone) {
                    continue;
                }

                $message = sprintf(
                    'Bonjour %s, rappel pour le loyer de %s (%s) : reste à payer %s FCFA (échéance le %s). Merci.',
                    $bail->locataire->nom,
                    $bail->bien->libelle,
                    CarbonImmutable::parse($mois.'-01')->translatedFormat('F Y'),
                    number_format($periode['solde'], 0, ',', ' '),
                    $periode['echeance']->format('d/m/Y')
                );

                $ok = $client->envoyer($canal, $bail->locataire->telephone, $message);

                RappelLoyer::create([
                    'agence_id' => $agence->id,
                    'bail_id' => $bail->id,
                    'locataire_id' => $bail->locataire_id,
                    'mois' => $mois,
                    'canal' => $canal,
                    'destinataire' => $bail->locataire->telephone,
                    'message' => $message,
                    'statut' => $ok ? 'envoye' : 'echoue',
                    'envoye_le' => now(),
                ]);

                if ($ok) {
                    $envoyes++;
                }
            }
        }

        $this->info("{$envoyes} rappel(s) envoyé(s).");

        return self::SUCCESS;
    }
}
