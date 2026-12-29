<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreerSuperAdmin extends Command
{
    protected $signature = 'superadmin:creer';

    protected $description = "Crée le compte super-administrateur (l'éditeur du logiciel)";

    public function handle(): int
    {
        $donnees = [
            'name' => $this->ask('Nom'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Mot de passe (8 caractères minimum)'),
        ];

        $validateur = Validator::make($donnees, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validateur->fails()) {
            foreach ($validateur->errors()->all() as $erreur) {
                $this->error($erreur);
            }

            return self::FAILURE;
        }

        User::create($donnees + ['role' => 'super_admin']);
        $this->info("Super-admin créé : {$donnees['email']}");

        return self::SUCCESS;
    }
}
