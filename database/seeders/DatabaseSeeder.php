<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Aucun mot de passe par défaut : le dépôt est public.
        // Sans ces variables, utiliser : php artisan superadmin:creer
        $email = env('SAAS_ADMIN_EMAIL');
        $motDePasse = env('SAAS_ADMIN_PASSWORD');

        if (! $email || ! $motDePasse) {
            $this->command?->warn('Super-admin non créé. Lancez : php artisan superadmin:creer');

            return;
        }

        User::firstOrCreate(
            ['email' => $email],
            ['name' => 'Super administrateur', 'password' => $motDePasse, 'role' => 'super_admin']
        );
    }
}
