<?php

namespace App\Console\Commands;

use App\Mail\AbonnementExpirationProche;
use App\Models\Agence;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class NotifierExpirationProche extends Command
{
    protected $signature = 'agences:notifier-expiration';

    protected $description = "Prévient les gérants dont l'abonnement expire dans 7 jours";

    public function handle(): int
    {
        $agences = Agence::where('statut', 'actif')
            ->whereDate('abonne_jusqu_au', today()->addDays(7))
            ->with(['users' => fn ($q) => $q->where('role', 'gerant')])
            ->get();

        $envoyes = 0;

        foreach ($agences as $agence) {
            foreach ($agence->users as $gerant) {
                Mail::to($gerant->email)->send(new AbonnementExpirationProche($agence));
                $envoyes++;
            }
        }

        $this->info("{$envoyes} email(s) envoyé(s).");

        return self::SUCCESS;
    }
}
