<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\Bien;
use App\Models\PaiementAbonnement;
use App\Models\Proprietaire;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SaasPhase2Test extends TestCase
{
    use RefreshDatabase;

    private function creerGerant(array $agenceAttrs = []): User
    {
        $agence = Agence::create($agenceAttrs + [
            'nom' => 'Agence SaaS',
            'telephone' => '+2250700000000',
            'type' => 'agence',
            'formule' => 'essai',
            'abonne_jusqu_au' => today()->addDays(10),
        ]);

        return User::factory()->create([
            'agence_id' => $agence->id,
            'role' => 'gerant',
        ]);
    }

    public function test_bouton_deconnexion_visible_dans_la_barre_superieure(): void
    {
        $gerant = $this->creerGerant();

        $this->actingAs($gerant)
            ->get('/accueil')
            ->assertOk()
            ->assertSee('class="topbar-logout"', false)
            ->assertSee('Déconnexion');
    }

    public function test_page_connexion_propose_un_bouton_de_retour_a_l_accueil(): void
    {
        $this->get('/connexion')
            ->assertOk()
            ->assertSee('class="btn btn-light btn-block auth-home-link" href="/"', false)
            ->assertSee('Retour à l’accueil');
    }

    public function test_limites_formule_essai_sur_biens_et_utilisateurs(): void
    {
        $gerant = $this->creerGerant();
        $prop = Proprietaire::create([
            'agence_id' => $gerant->agence_id,
            'nom' => 'Owner 1',
            'telephone' => '01020304',
            'taux_commission' => 10,
        ]);

        for ($i = 1; $i <= 5; $i++) {
            Bien::create([
                'proprietaire_id' => $prop->id,
                'libelle' => "Bien {$i}",
                'quartier' => 'Cocody',
                'loyer' => 100000,
            ]);
        }

        // 6e bien bloqué en formule Essai (max 5)
        $this->actingAs($gerant)
            ->post('/biens', [
                'libelle' => 'Bien 6',
                'quartier' => 'Plateau',
                'loyer' => 150000,
                'proprietaire_id' => $prop->id,
            ])
            ->assertSessionHasErrors('limite');

        // 2e utilisateur autorisé (gérant + 1 agent = 2/2)
        $this->actingAs($gerant)
            ->post('/equipe', [
                'name' => 'Agent 1',
                'email' => 'agent1@example.com',
                'password' => 'secret1234',
                'droits' => ['encaisser_loyers' => '1'],
            ])
            ->assertRedirect('/equipe');

        // 3e utilisateur bloqué en formule Essai (max 2)
        $this->actingAs($gerant)
            ->post('/equipe', [
                'name' => 'Agent 2',
                'email' => 'agent2@example.com',
                'password' => 'secret1234',
            ])
            ->assertSessionHasErrors('limite');
    }

    public function test_paiement_abonnement_en_ligne_et_renouvellement_webhook_idempotent(): void
    {
        $gerant = $this->creerGerant([
            'formule' => 'essai',
            'abonne_jusqu_au' => today()->addDays(5),
        ]);

        $this->actingAs($gerant)
            ->get('/abonnement')
            ->assertOk()
            ->assertSee('Essai');

        $response = $this->actingAs($gerant)
            ->post('/abonnement/payer', [
                'formule' => 'standard',
                'duree_mois' => 3,
                'mode' => 'wave',
            ]);

        $paiement = PaiementAbonnement::firstOrFail();
        $this->assertSame('en_attente', $paiement->statut);
        $this->assertSame(45000, $paiement->montant);
        $response->assertRedirect(route('abonnement.checkout', $paiement->reference));

        // Webhook signé avec HMAC
        $payload = json_encode([
            'reference' => $paiement->reference,
            'statut' => 'valide',
        ]);
        $secret = (string) config('services.paiement.webhook_secret');
        $signature = hash_hmac('sha256', $payload, $secret);

        // Signature invalide rejetée
        $this->postJson('/webhooks/paiement-abonnement', ['reference' => $paiement->reference, 'statut' => 'valide'])
            ->assertUnauthorized();

        // Webhook valide -> prolonge à partir de abonne_jusqu_au + 1 jour + 3 mois - 1 jour
        $attendue = today()->addDays(5)->addDay()->addMonths(3)->subDay()->toDateString();

        $this->call('POST', '/webhooks/paiement-abonnement', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SIGNATURE' => $signature,
        ], $payload)->assertOk()->assertJson([
            'statut' => 'valide',
            'abonne_jusqu_au' => $attendue,
        ]);

        $agence = $gerant->agence->fresh();
        $this->assertSame('standard', $agence->formule);
        $this->assertSame($attendue, $agence->abonne_jusqu_au->toDateString());

        // Idempotence : un second appel ne prolonge pas une deuxième fois
        $this->call('POST', '/webhooks/paiement-abonnement', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SIGNATURE' => $signature,
        ], $payload)->assertOk();
        $this->assertSame($attendue, $agence->fresh()->abonne_jusqu_au->toDateString());
    }

    public function test_gestion_equipe_et_droits_agent(): void
    {
        $gerant = $this->creerGerant(['formule' => 'pro']);

        $this->actingAs($gerant)->get('/equipe')->assertOk();
        $this->actingAs($gerant)->post('/equipe', [
            'name' => 'Kouadio Agent',
            'email' => 'kouadio@example.com',
            'password' => 'motdepasse123',
            'droits' => ['encaisser_loyers' => '1', 'voir_impayes' => '1'],
        ])->assertRedirect('/equipe');

        $agent = User::where('email', 'kouadio@example.com')->firstOrFail();

        // L'agent n'a pas accès aux écrans gérant ni aux reversements
        $this->actingAs($agent)->get('/equipe')->assertForbidden();
        $this->actingAs($agent)->get('/abonnement')->assertForbidden();
        $this->actingAs($agent)->get('/reversements')->assertForbidden();
        $this->actingAs($agent)->get('/impayes')->assertOk();

        // Le gérant accorde voir_reversements
        $this->actingAs($gerant)->put("/equipe/{$agent->id}", [
            'droits' => ['encaisser_loyers' => '1', 'voir_impayes' => '1', 'voir_reversements' => '1'],
            'actif' => '1',
        ])->assertRedirect('/equipe');

        $this->actingAs($agent->fresh())->get('/reversements')->assertOk();

        // Désactivation empêche la connexion
        $this->actingAs($gerant)->put("/equipe/{$agent->id}", [
            'droits' => [],
        ])->assertRedirect('/equipe');

        $this->post('/deconnexion');
        $this->post('/connexion', [
            'email' => 'kouadio@example.com',
            'password' => 'motdepasse123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_mot_de_passe_oublie_et_reinitialisation(): void
    {
        Notification::fake();
        $gerant = $this->creerGerant();

        $this->get('/mot-de-passe-oublie')->assertOk();
        $this->post('/mot-de-passe-oublie', ['email' => $gerant->email])
            ->assertSessionHas('status');

        $tokenCapture = null;
        Notification::assertSentTo($gerant, ResetPassword::class, function ($notification) use (&$tokenCapture) {
            $tokenCapture = $notification->token;

            return true;
        });

        $this->assertNotNull($tokenCapture);

        $this->get("/reinitialiser-mot-de-passe/{$tokenCapture}?email=".urlencode($gerant->email))
            ->assertOk();

        $this->post('/reinitialiser-mot-de-passe', [
            'token' => $tokenCapture,
            'email' => $gerant->email,
            'password' => 'NouveauPass2026!',
            'password_confirmation' => 'NouveauPass2026!',
        ])->assertRedirect('/connexion');

        $this->assertTrue(Hash::check('NouveauPass2026!', $gerant->fresh()->password));
    }
}
