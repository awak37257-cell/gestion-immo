<?php

namespace Tests\Feature;

use App\Mail\QuittanceLoyerMail;
use App\Models\Agence;
use App\Models\Bail;
use App\Models\Bien;
use App\Models\Locataire;
use App\Models\Paiement;
use App\Models\Proprietaire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GestionLocativePhase1Test extends TestCase
{
    use RefreshDatabase;

    private function creerAgence(string $role = 'gerant'): User
    {
        $agence = Agence::create([
            'nom' => 'Agence Horizon',
            'telephone' => '+2250700000000',
            'type' => 'agence',
            'abonne_jusqu_au' => today()->addDays(30),
        ]);

        return User::factory()->create([
            'agence_id' => $agence->id,
            'role' => $role,
        ]);
    }

    public function test_crud_proprietaires_locataires_contrats_et_paiements(): void
    {
        $gerant = $this->creerAgence('gerant');
        $this->actingAs($gerant);

        $this->get('/proprietaires/creer')->assertOk();
        $this->post('/proprietaires', [
            'nom' => 'Moussa Diallo',
            'telephone' => '+2250701020304',
            'taux_commission' => '10',
        ])->assertRedirect('/proprietaires');

        $proprietaire = Proprietaire::firstOrFail();
        $this->get("/proprietaires/{$proprietaire->id}/modifier")->assertOk();
        $this->put("/proprietaires/{$proprietaire->id}", [
            'nom' => 'Moussa Diallo Modifié',
            'telephone' => '+2250701020304',
            'taux_commission' => '12.5',
        ])->assertRedirect('/proprietaires');
        $this->assertSame('Moussa Diallo Modifié', $proprietaire->fresh()->nom);

        $this->post('/locataires', [
            'nom' => 'Aminata Koné',
            'telephone' => '+2250505050505',
            'email' => 'aminata@example.com',
        ])->assertRedirect('/locataires');
        $locataire = Locataire::firstOrFail();

        $bien = Bien::create([
            'proprietaire_id' => $proprietaire->id,
            'libelle' => 'Villa Riviera',
            'quartier' => 'Riviera',
            'loyer' => 200000,
        ]);

        // Un propriétaire lié à un bien ne peut pas être supprimé
        $this->delete("/proprietaires/{$proprietaire->id}")->assertSessionHasErrors('suppression');
        $this->assertDatabaseHas('proprietaires', ['id' => $proprietaire->id]);

        $moisCourant = today()->format('Y-m');
        $debut = today()->startOfMonth()->toDateString();

        $this->get('/contrats/creer')->assertOk();
        $this->post('/contrats', [
            'bien_id' => $bien->id,
            'locataire_id' => $locataire->id,
            'loyer' => 200000,
            'caution' => 400000,
            'date_debut' => $debut,
            'jour_echeance' => 5,
            'premier_mois_suivi' => $moisCourant,
        ])->assertRedirect('/contrats');
        $bail = Bail::firstOrFail();

        $this->get('/paiements/creer')->assertOk();
        $this->post('/paiements', [
            'bail_id' => $bail->id,
            'mois' => $moisCourant,
            'montant' => 200000,
            'mode' => 'wave',
            'paye_le' => today()->toDateString(),
        ])->assertRedirect('/paiements');

        $paiement = Paiement::firstOrFail();
        $this->assertSame('12.5', (string) (float) $paiement->taux_commission);

        // Suppression en cascade dans l'ordre inverse
        $this->delete("/paiements/{$paiement->id}")->assertRedirect('/paiements');
        $this->delete("/contrats/{$bail->id}")->assertRedirect('/contrats');
        $this->delete("/locataires/{$locataire->id}")->assertRedirect('/locataires');
        $this->assertDatabaseCount('paiements', 0);
        $this->assertDatabaseCount('baux', 0);
        $this->assertDatabaseCount('locataires', 0);
    }

    public function test_agent_peut_encaisser_mais_pas_modifier_ou_supprimer(): void
    {
        $gerant = $this->creerAgence('gerant');
        $agent = User::factory()->create([
            'agence_id' => $gerant->agence_id,
            'role' => 'agent',
        ]);

        $prop = Proprietaire::create([
            'agence_id' => $gerant->agence_id,
            'nom' => 'Owner',
            'telephone' => '01020304',
            'taux_commission' => 10,
        ]);
        $loc = Locataire::create([
            'agence_id' => $gerant->agence_id,
            'nom' => 'Tenant',
            'telephone' => '05060708',
        ]);
        $bien = Bien::create([
            'proprietaire_id' => $prop->id,
            'libelle' => 'Studio Plateau',
            'quartier' => 'Plateau',
            'loyer' => 100000,
        ]);
        $bail = Bail::create([
            'bien_id' => $bien->id,
            'locataire_id' => $loc->id,
            'loyer' => 100000,
            'caution' => 100000,
            'date_debut' => today()->startOfMonth()->toDateString(),
            'jour_echeance' => 5,
            'premier_mois_suivi' => today()->startOfMonth()->toDateString(),
        ]);

        $this->actingAs($agent)
            ->post('/paiements', [
                'bail_id' => $bail->id,
                'mois' => today()->format('Y-m'),
                'montant' => 100000,
                'mode' => 'especes',
                'paye_le' => today()->toDateString(),
            ])
            ->assertRedirect('/paiements');

        $paiement = Paiement::firstOrFail();

        $this->actingAs($agent)->get("/paiements/{$paiement->id}/modifier")->assertForbidden();
        $this->actingAs($agent)->delete("/paiements/{$paiement->id}")->assertForbidden();
        $this->actingAs($agent)->get('/proprietaires/creer')->assertForbidden();
    }

    public function test_suivi_impayes_quittance_pdf_email_et_reversements(): void
    {
        Mail::fake();

        $gerant = $this->creerAgence('gerant');
        $prop = Proprietaire::create([
            'agence_id' => $gerant->agence_id,
            'nom' => 'Kouassi Paul',
            'telephone' => '+2250700112233',
            'taux_commission' => 10,
        ]);
        $loc = Locataire::create([
            'agence_id' => $gerant->agence_id,
            'nom' => 'Soro Fatou',
            'telephone' => '+2250500112233',
            'email' => 'fatou@example.com',
        ]);
        $bien = Bien::create([
            'proprietaire_id' => $prop->id,
            'libelle' => 'Appartement Marcory',
            'quartier' => 'Marcory',
            'loyer' => 150000,
        ]);

        $moisPasse = today()->subMonth()->startOfMonth();
        $bail = Bail::create([
            'bien_id' => $bien->id,
            'locataire_id' => $loc->id,
            'loyer' => 150000,
            'caution' => 300000,
            'date_debut' => $moisPasse->toDateString(),
            'jour_echeance' => 5,
            'premier_mois_suivi' => $moisPasse->toDateString(),
        ]);

        $this->actingAs($gerant);

        // Mois passé non payé -> apparaît en impayé
        $this->get('/impayes?mois='.today()->format('Y-m'))
            ->assertOk()
            ->assertSee('Soro Fatou')
            ->assertSee('150 000 FCFA');

        // Encaissement du mois passé
        $paiement = Paiement::create([
            'bail_id' => $bail->id,
            'user_id' => $gerant->id,
            'mois' => $moisPasse->toDateString(),
            'montant' => 150000,
            'mode' => 'orange_money',
            'paye_le' => today()->toDateString(),
            'taux_commission' => 10,
        ]);

        // Quittance PDF
        $pdfResponse = $this->get("/paiements/{$paiement->id}/quittance")->assertOk();
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        // Envoi par email
        $this->post("/paiements/{$paiement->id}/quittance/email")->assertRedirect();
        Mail::assertSent(QuittanceLoyerMail::class, fn ($mail) => $mail->hasTo('fatou@example.com'));

        // Reversements : 150 000 brut - 15 000 commission (10%) = 135 000 net
        $this->get('/reversements?mois='.$moisPasse->format('Y-m'))
            ->assertOk()
            ->assertSee('Kouassi Paul')
            ->assertSee('150 000 FCFA')
            ->assertSee('15 000 FCFA')
            ->assertSee('135 000 FCFA');

        // Isolation multi-agence
        $autreGerant = $this->creerAgence('gerant');
        $this->actingAs($autreGerant)
            ->get("/paiements/{$paiement->id}/quittance")
            ->assertNotFound();
    }
}
