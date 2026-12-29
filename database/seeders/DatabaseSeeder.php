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
        User::firstOrCreate(
            ['email' => env('SAAS_ADMIN_EMAIL', 'admin@immosuite.test')],
            [
                'name' => 'Super administrateur',
                'password' => env('SAAS_ADMIN_PASSWORD', 'Password123!'),
                'role' => 'super_admin',
            ]
        );
    }
}
