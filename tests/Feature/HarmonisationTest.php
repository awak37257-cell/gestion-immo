<?php

namespace Tests\Feature;

use App\Mail\AbonnementExpirationProche;
use App\Models\Agence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class HarmonisationTest extends TestCase
{
    use RefreshDatabase;

    private function gerant(array $agence = []): User
    {
        $a = Agence::create($agence + [
            'nom' => 'Horizon', 'telephone' => '0700000000', 'type' => 'agence',
            'abonne_jusqu_au' => today()->addDays(7),
        ]);

        return User::factory()->create(['role' => 'gerant', 'agence_id' => $a->id]);
    }

    private function superAdmin(): User
    {
        return User::factory()->create(['role' => 'super_admin']);
    }

    public function test_expired_agency_is_logged_out(): void
    {
        $user = $this->gerant(['abonne_jusqu_au' => today()->subDay()]);

        $this->actingAs($user)->get('/accueil')->assertRedirect('/connexion');
        $this->assertGuest();
    }

    public function test_super_admin_can_enter_and_leave_a_tenant_space(): void
    {
        $admin = $this->superAdmin();
        $user = $this->gerant(['statut' => 'suspendu']);

        $this->actingAs($admin)->post("/admin/organisations/{$user->agence_id}/impersonner")->assertRedirect('/accueil');
        $this->assertAuthenticatedAs($user);
        $this->get('/accueil')->assertOk()->assertSee('Mode assistance');
        $this->get('/parametres')->assertOk();
        $this->post('/impersonation/quitter')->assertRedirect('/admin/organisations');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_tenant_cannot_use_super_admin_actions_or_fake_return(): void
    {
        $user = $this->gerant();

        $this->actingAs($user)->post("/admin/organisations/{$user->agence_id}/impersonner")->assertForbidden();
        $this->get('/admin/organisations/export')->assertForbidden();
        $this->post('/impersonation/quitter')->assertForbidden();
    }

    public function test_export_edit_and_password_reset(): void
    {
        $user = $this->gerant();
        $this->actingAs($this->superAdmin());

        $this->assertStringContainsString('Horizon', $this->get('/admin/organisations/export')->assertOk()->streamedContent());
        $this->put("/admin/organisations/{$user->agence_id}", ['nom' => 'Nouveau nom', 'telephone' => '0101'])->assertRedirect();
        $this->assertSame('Nouveau nom', $user->agence->fresh()->nom);
        $ancien = $user->password;
        $this->post("/admin/organisations/{$user->agence_id}/reinitialiser-mot-de-passe")->assertRedirect();
        $this->assertNotSame($ancien, $user->fresh()->password);
        $this->get("/admin/organisations/{$user->agence_id}")->assertOk();
    }

    public function test_tenant_updates_profile_and_password(): void
    {
        $user = $this->gerant();
        $this->actingAs($user);
        $this->get('/parametres')->assertOk()->assertSee('Mon profil');

        $this->post('/parametres/profil', ['name' => 'Awa', 'email' => 'awa@example.com', 'telephone' => '0505'])->assertSessionHasNoErrors();
        $this->assertSame('0505', $user->agence->fresh()->telephone);

        $this->post('/parametres/mot-de-passe', [
            'current_password' => 'password', 'password' => 'nouveau-secret', 'password_confirmation' => 'nouveau-secret',
        ])->assertSessionHasNoErrors();
    }

    public function test_expiration_notice_is_sent_seven_days_before(): void
    {
        Mail::fake();
        $user = $this->gerant();

        $this->artisan('agences:notifier-expiration')->assertSuccessful();
        Mail::assertSent(AbonnementExpirationProche::class, fn ($mail) => $mail->hasTo($user->email));
    }
}
