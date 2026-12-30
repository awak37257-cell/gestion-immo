<?php

namespace Tests\Feature;

use App\Models\AccountRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_client_can_submit_an_account_request(): void
    {
        $this->post('/demande-compte', [
            'type' => 'agence',
            'formule' => 'standard',
            'nom_agence' => 'Horizon Immobilier',
            'name' => 'Awa Konaté',
            'telephone' => '+221770000000',
            'email' => 'awa@example.com',
            'message' => 'Nous souhaitons gérer 40 biens.',
        ])
            ->assertRedirect('/#demande');

        $this->assertDatabaseHas('account_requests', [
            'nom_agence' => 'Horizon Immobilier',
            'email' => 'awa@example.com',
            'status' => 'pending',
        ]);
    }

    public function test_super_admin_sees_request_and_creates_its_account(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'agence_id' => null,
        ]);
        $accountRequest = AccountRequest::create([
            'type' => 'agence',
            'formule' => 'standard',
            'nom_agence' => 'Horizon Immobilier',
            'name' => 'Awa Konaté',
            'telephone' => '+221770000000',
            'email' => 'awa@example.com',
            'status' => 'pending',
        ]);

        $this->actingAs($superAdmin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('ENTRÉES PUBLIQUES')
            ->assertSee('Horizon Immobilier');

        $this->actingAs($superAdmin)
            ->get('/admin/comptes/creer?demande='.$accountRequest->id)
            ->assertOk()
            ->assertSee('awa@example.com');

        $this->actingAs($superAdmin)
            ->post('/admin/comptes', [
                'type' => 'agence',
                'formule' => 'standard',
                'nom_agence' => 'Horizon Immobilier',
                'name' => 'Awa Konaté',
                'telephone' => '+221770000000',
                'email' => 'awa@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'request_id' => $accountRequest->id,
            ])
            ->assertRedirect('/admin');

        $this->assertDatabaseHas('users', [
            'email' => 'awa@example.com',
            'role' => 'gerant',
        ]);
        $this->assertDatabaseHas('account_requests', [
            'id' => $accountRequest->id,
            'status' => 'approved',
            'processed_by' => $superAdmin->id,
        ]);

        auth()->logout();
        $this->post('/connexion', [
            'email' => 'awa@example.com',
            'password' => 'password123',
        ])->assertRedirect('/accueil');
    }

    public function test_super_admin_can_reject_a_request(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'agence_id' => null,
        ]);
        $accountRequest = AccountRequest::create([
            'type' => 'proprietaire',
            'formule' => 'essai',
            'nom_agence' => 'Patrimoine Konaté',
            'name' => 'Awa Konaté',
            'telephone' => '+221770000000',
            'email' => 'awa@example.com',
        ]);

        $this->actingAs($superAdmin)
            ->post('/admin/demandes/'.$accountRequest->id.'/rejeter')
            ->assertRedirect('/admin');

        $this->assertSame('rejected', $accountRequest->fresh()->status);
    }
}
