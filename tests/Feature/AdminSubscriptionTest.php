<?php

namespace Tests\Feature;

use App\Models\AccountRequest;
use App\Models\Agence;
use App\Models\Bail;
use App\Models\Bien;
use App\Models\Locataire;
use App\Models\Paiement;
use App\Models\PaiementAbonnement;
use App\Models\Proprietaire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        return User::factory()->create([
            'role' => 'super_admin',
            'agence_id' => null,
        ]);
    }

    private function makeAgence(array $attributes = []): Agence
    {
        return Agence::create(array_merge([
            'nom' => 'Agence Horizon',
            'telephone' => '+221770000000',
            'type' => 'agence',
            'statut' => 'actif',
            'abonne_jusqu_au' => today()->addDays(15)->toDateString(),
        ], $attributes));
    }

    public function test_only_super_admin_can_access_organisation_pages(): void
    {
        $gerant = User::factory()->create(['role' => 'gerant', 'agence_id' => null]);

        foreach (['/admin/organisations', '/admin/demandes', '/admin/paiements'] as $url) {
            $this->actingAs($gerant)->get($url)->assertForbidden();
        }
    }

    public function test_super_admin_pages_list_organisations_requests_and_payments(): void
    {
        $superAdmin = $this->superAdmin();
        $agence = $this->makeAgence();
        $expired = $this->makeAgence([
            'nom' => 'Agence Retard',
            'abonne_jusqu_au' => today()->subDays(4)->toDateString(),
        ]);
        AccountRequest::create([
            'type' => 'agence',
            'nom_agence' => 'Horizon Immobilier',
            'name' => 'Awa Konaté',
            'telephone' => '+221770000001',
            'email' => 'awa@example.com',
            'status' => 'pending',
        ]);

        PaiementAbonnement::create([
            'agence_id' => $agence->id,
            'montant' => 25000,
            'duree_mois' => 1,
            'mode' => 'wave',
            'paye_le' => today()->toDateString(),
            'periode_debut' => today()->toDateString(),
            'periode_fin' => today()->addMonth()->toDateString(),
            'enregistre_par' => $superAdmin->id,
        ]);

        $this->actingAs($superAdmin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Comptes expirés')
            ->assertSee('Agence Retard')
            ->assertSee('Comptes expirés à relancer');

        $this->actingAs($superAdmin)
            ->get('/admin/organisations')
            ->assertOk()
            ->assertSee('Agence Horizon')
            ->assertSee('Agence Retard')
            ->assertSee('Expiré');

        $this->actingAs($superAdmin)
            ->get('/admin/organisations?statut=expire')
            ->assertOk()
            ->assertSee('Agence Retard')
            ->assertDontSee('Agence Horizon');

        $this->actingAs($superAdmin)
            ->get('/admin/organisations/' . $expired->id)
            ->assertOk()
            ->assertSee('Agence Retard')
            ->assertSee('Renouveler / encaisser')
            ->assertSee('Historique des paiements');

        $this->actingAs($superAdmin)
            ->get('/admin/demandes')
            ->assertOk()
            ->assertSee('Horizon Immobilier')
            ->assertSee('En attente');

        $this->actingAs($superAdmin)
            ->get('/admin/demandes?statut=approved')
            ->assertOk()
            ->assertDontSee('Horizon Immobilier');

        $this->actingAs($superAdmin)
            ->get('/admin/paiements')
            ->assertOk()
            ->assertSee('Agence Horizon')
            ->assertSee('25 000 FCFA');
    }

    public function test_super_admin_can_renew_an_expired_organisation_and_keep_payment_history(): void
    {
        $superAdmin = $this->superAdmin();
        $agence = $this->makeAgence([
            'nom' => 'Agence Retard',
            'abonne_jusqu_au' => today()->subDays(4)->toDateString(),
            'statut' => 'suspendu',
        ]);

        $response = $this->actingAs($superAdmin)
            ->post('/admin/organisations/' . $agence->id . '/renouveler', [
                'montant' => 45000,
                'duree_mois' => 3,
                'mode' => 'wave',
                'paye_le' => today()->toDateString(),
                'note' => 'Paiement trimestriel',
            ]);

        $expectedEnd = today()->addMonthsNoOverflow(3)->subDay();

        $response
            ->assertRedirect('/admin/organisations/' . $agence->id)
            ->assertSessionHas('status');

        $agence->refresh();
        $this->assertSame('actif', $agence->statut);
        $this->assertSame($expectedEnd->toDateString(), $agence->abonne_jusqu_au->toDateString());

        $paiement = PaiementAbonnement::firstOrFail();
        $this->assertSame($agence->id, $paiement->agence_id);
        $this->assertSame(45000, (int) $paiement->montant);
        $this->assertSame(3, (int) $paiement->duree_mois);
        $this->assertSame('wave', $paiement->mode);
        $this->assertSame(today()->toDateString(), $paiement->periode_debut->toDateString());
        $this->assertSame($expectedEnd->toDateString(), $paiement->periode_fin->toDateString());
        $this->assertSame($superAdmin->id, $paiement->enregistre_par);

        $this->actingAs($superAdmin)
            ->get('/admin/organisations/' . $agence->id)
            ->assertOk()
            ->assertSee('45 000 FCFA')
            ->assertSee('Paiement trimestriel')
            ->assertSee('Actif');
    }

    public function test_renewing_an_active_organisation_extends_from_current_expiry(): void
    {
        $superAdmin = $this->superAdmin();
        $expiry = today()->addDays(10);
        $agence = $this->makeAgence([
            'abonne_jusqu_au' => $expiry->toDateString(),
        ]);

        $this->actingAs($superAdmin)
            ->post('/admin/organisations/' . $agence->id . '/renouveler', [
                'montant' => 25000,
                'duree_mois' => 1,
                'mode' => 'especes',
                'paye_le' => today()->toDateString(),
            ])
            ->assertRedirect('/admin/organisations/' . $agence->id);

        $agence->refresh();
        $this->assertSame($expiry->copy()->addMonthNoOverflow()->toDateString(), $agence->abonne_jusqu_au->toDateString());
    }

    public function test_super_admin_can_suspend_and_reactivate_an_organisation(): void
    {
        $superAdmin = $this->superAdmin();
        $agence = $this->makeAgence();

        $this->actingAs($superAdmin)
            ->post('/admin/organisations/' . $agence->id . '/suspendre')
            ->assertRedirect('/admin/organisations/' . $agence->id);

        $this->assertSame('suspendu', $agence->fresh()->statut);

        $this->actingAs($superAdmin)
            ->post('/admin/organisations/' . $agence->id . '/reactiver')
            ->assertRedirect('/admin/organisations/' . $agence->id);

        $this->assertSame('actif', $agence->fresh()->statut);
    }

    public function test_suspended_organisation_cannot_login(): void
    {
        $agence = $this->makeAgence(['statut' => 'suspendu']);
        User::factory()->create([
            'email' => 'gerant@example.com',
            'password' => 'password123',
            'role' => 'gerant',
            'agence_id' => $agence->id,
        ]);

        $this->post('/connexion', [
            'email' => 'gerant@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_super_admin_can_delete_an_expired_organisation_with_its_data(): void
    {
        $superAdmin = $this->superAdmin();
        $agence = $this->makeAgence([
            'abonne_jusqu_au' => today()->subDays(2)->toDateString(),
        ]);
        $proprietaire = Proprietaire::create([
            'agence_id' => $agence->id,
            'nom' => 'M. Diallo',
            'telephone' => '+221770000010',
            'taux_commission' => 10,
        ]);
        $locataire = Locataire::create([
            'agence_id' => $agence->id,
            'nom' => 'Mme Fall',
            'telephone' => '+221770000011',
        ]);
        $bien = Bien::create([
            'proprietaire_id' => $proprietaire->id,
            'libelle' => 'Villa Almadies',
            'quartier' => 'Almadies',
            'loyer' => 500000,
        ]);
        $bail = Bail::create([
            'bien_id' => $bien->id,
            'locataire_id' => $locataire->id,
            'loyer' => 500000,
            'caution' => 1000000,
            'date_debut' => today()->subMonths(2)->toDateString(),
        ]);
        $gerant = User::factory()->create(['role' => 'gerant', 'agence_id' => $agence->id]);
        Paiement::create([
            'bail_id' => $bail->id,
            'user_id' => $gerant->id,
            'mois' => today()->startOfMonth()->toDateString(),
            'montant' => 500000,
            'mode' => 'wave',
            'paye_le' => today()->toDateString(),
        ]);
        PaiementAbonnement::create([
            'agence_id' => $agence->id,
            'montant' => 25000,
            'duree_mois' => 1,
            'mode' => 'wave',
            'paye_le' => today()->subMonth()->toDateString(),
            'periode_debut' => today()->subMonth()->toDateString(),
            'periode_fin' => today()->subDay()->toDateString(),
        ]);

        $this->actingAs($superAdmin)
            ->post('/admin/organisations/' . $agence->id . '/supprimer')
            ->assertRedirect('/admin/organisations');

        $this->assertDatabaseMissing('agences', ['id' => $agence->id]);
        $this->assertDatabaseMissing('proprietaires', ['id' => $proprietaire->id]);
        $this->assertDatabaseMissing('locataires', ['id' => $locataire->id]);
        $this->assertDatabaseMissing('biens', ['id' => $bien->id]);
        $this->assertDatabaseMissing('baux', ['id' => $bail->id]);
        $this->assertDatabaseMissing('users', ['id' => $gerant->id]);
        $this->assertEquals(0, Paiement::count());
        $this->assertEquals(0, PaiementAbonnement::count());
    }

    public function test_active_organisation_cannot_be_deleted(): void
    {
        $superAdmin = $this->superAdmin();
        $agence = $this->makeAgence();

        $this->actingAs($superAdmin)
            ->from('/admin/organisations/' . $agence->id)
            ->post('/admin/organisations/' . $agence->id . '/supprimer')
            ->assertRedirect('/admin/organisations/' . $agence->id)
            ->assertSessionHas('error');

        $this->assertDatabaseHas('agences', ['id' => $agence->id]);
    }
}
