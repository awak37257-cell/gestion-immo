<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_can_create_accounts(): void
    {
        $user = User::factory()->create([
            'role' => 'gerant',
            'agence_id' => null,
        ]);

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();

        $this->actingAs($user)
            ->post('/admin/comptes', [])
            ->assertForbidden();
    }

    public function test_super_admin_creates_owner_account_and_linked_owner(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'agence_id' => null,
            'proprietaire_id' => null,
        ]);

        $this->actingAs($superAdmin)
            ->post('/admin/comptes', [
                'type' => 'proprietaire',
                'nom_agence' => 'Patrimoine Konaté',
                'name' => 'Awa Konaté',
                'telephone' => '+221770000000',
                'email' => 'awa@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect('/admin');

        $account = User::where('email', 'awa@example.com')->firstOrFail();

        $this->assertSame('gerant', $account->role);
        $this->assertSame('proprietaire', $account->agence->type);
        $this->assertSame('Awa Konaté', $account->proprietaire->nom);
        $this->assertEquals(0, $account->proprietaire->taux_commission);
    }

    public function test_super_admin_is_redirected_to_admin_dashboard(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'agence_id' => null,
        ]);

        $this->actingAs($superAdmin)
            ->get('/accueil')
            ->assertRedirect('/admin');

        $this->actingAs($superAdmin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Vue générale')
            ->assertSee('Croissance des organisations')
            ->assertSee('Organisations récentes')
            ->assertSee('class="topbar-logout"', false)
            ->assertSee('Déconnexion');
    }
}
