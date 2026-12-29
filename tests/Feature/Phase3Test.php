<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\Bail;
use App\Models\Bien;
use App\Models\JournalActivite;
use App\Models\Locataire;
use App\Models\Paiement;
use App\Models\Proprietaire;
use App\Models\RappelLoyer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3Test extends TestCase
{
    use RefreshDatabase;

    private function creerAgence(): User
    {
        $agence = Agence::create([
            'nom' => 'Agence Phase 3',
            'telephone' => '+2250700000000',
            'type' => 'agence',
            'formule' => 'pro',
            'abonne_jusqu_au' => today()->addDays(30),
        ]);

        return User::factory()->create([
            'agence_id' => $agence->id,
            'role' => 'gerant',
        ]);
    }

    public function test_rappels_automatiques_et_manuels_sms_whatsapp(): void
    {
        $gerant = $this->creerAgence();
        $prop = Proprietaire::create([
            'agence_id' => $gerant->agence_id,
            'nom' => 'Proprio A',
            'telephone' => '+22501010101',
            'taux_commission' => 10,
        ]);
        $loc = Locataire::create([
            'agence_id' => $gerant->agence_id,
            'nom' => 'Locataire Retard',
            'telephone' => '+22505050505',
        ]);
        $bien = Bien::create([
            'proprietaire_id' => $prop->id,
            'libelle' => 'Appartement B1',
            'quartier' => 'Cocody',
            'loyer' => 180000,
        ]);
        $bail = Bail::create([
            'bien_id' => $bien->id,
            'locataire_id' => $loc->id,
            'loyer' => 180000,
            'caution' => 360000,
            'date_debut' => today()->subMonth()->startOfMonth()->toDateString(),
            'jour_echeance' => 1,
            'premier_mois_suivi' => today()->startOfMonth()->toDateString(),
        ]);

        // Rappel automatique WhatsApp (1 seule fois)
        $this->artisan('loyers:envoyer-rappels --canal=whatsapp')->assertSuccessful();
        $this->assertDatabaseCount('rappels_loyers', 1);
        $this->assertSame('whatsapp', RappelLoyer::firstOrFail()->canal);

        // Second passage : pas de doublon
        $this->artisan('loyers:envoyer-rappels --canal=whatsapp')->assertSuccessful();
        $this->assertDatabaseCount('rappels_loyers', 1);

        // Rappel manuel SMS depuis /impayes
        $this->actingAs($gerant)
            ->post("/impayes/{$bail->id}/rappeler", [
                'canal' => 'sms',
                'mois' => today()->format('Y-m'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('rappels_loyers', [
            'bail_id' => $bail->id,
            'canal' => 'sms',
            'statut' => 'envoye',
        ]);
    }

    public function test_espace_locataire_et_proprietaire_lecture_seule(): void
    {
        $gerant = $this->creerAgence();
        $prop = Proprietaire::create([
            'agence_id' => $gerant->agence_id,
            'nom' => 'M. Traoré',
            'telephone' => '+22507111111',
            'taux_commission' => 10,
        ]);
        $loc = Locataire::create([
            'agence_id' => $gerant->agence_id,
            'nom' => 'Mme Bamba',
            'telephone' => '+22505222222',
        ]);
        $bien = Bien::create([
            'proprietaire_id' => $prop->id,
            'libelle' => 'Villa Angré',
            'quartier' => 'Angré',
            'loyer' => 300000,
        ]);
        $bail = Bail::create([
            'bien_id' => $bien->id,
            'locataire_id' => $loc->id,
            'loyer' => 300000,
            'caution' => 600000,
            'date_debut' => today()->startOfMonth()->toDateString(),
            'jour_echeance' => 5,
            'premier_mois_suivi' => today()->startOfMonth()->toDateString(),
        ]);
        $paiement = Paiement::create([
            'bail_id' => $bail->id,
            'user_id' => $gerant->id,
            'mois' => today()->startOfMonth()->toDateString(),
            'montant' => 300000,
            'mode' => 'wave',
            'paye_le' => today()->toDateString(),
            'taux_commission' => 10,
        ]);

        // Le gérant crée un accès locataire et un accès propriétaire
        $this->actingAs($gerant)->post('/equipe/acces-lecture', [
            'type_acces' => 'locataire',
            'cible_id' => $loc->id,
            'email' => 'bamba@example.com',
            'password' => 'secret1234',
        ])->assertRedirect('/equipe');

        $this->actingAs($gerant)->post('/equipe/acces-lecture', [
            'type_acces' => 'proprietaire',
            'cible_id' => $prop->id,
            'email' => 'traore@example.com',
            'password' => 'secret1234',
        ])->assertRedirect('/equipe');

        $userLoc = User::where('email', 'bamba@example.com')->firstOrFail();
        $userProp = User::where('email', 'traore@example.com')->firstOrFail();

        // Connexion locataire -> redirection vers /espace
        $this->post('/deconnexion');
        $this->post('/connexion', [
            'email' => 'bamba@example.com',
            'password' => 'secret1234',
        ])->assertRedirect('/espace');

        $this->actingAs($userLoc)->get('/espace')->assertOk()->assertSee('Villa Angré')->assertSee('300 000 FCFA');
        $this->actingAs($userLoc)->get("/espace/quittance/{$paiement->id}")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($userLoc)->get('/paiements')->assertForbidden();
        $this->actingAs($userLoc)->get('/journal')->assertForbidden();

        // Espace propriétaire : voit brut (300 000), commission (30 000), net (270 000)
        $this->actingAs($userProp)->get('/espace')
            ->assertOk()
            ->assertSee('300 000 FCFA')
            ->assertSee('30 000 FCFA')
            ->assertSee('270 000 FCFA');
        $this->actingAs($userProp)->get('/equipe')->assertForbidden();
    }

    public function test_journal_activite_trace_encaissements_et_suppressions(): void
    {
        $gerant = $this->creerAgence();
        $agent = User::factory()->create([
            'agence_id' => $gerant->agence_id,
            'role' => 'agent',
            'droits' => ['encaisser_loyers' => true],
        ]);
        $prop = Proprietaire::create([
            'agence_id' => $gerant->agence_id,
            'nom' => 'Owner J',
            'telephone' => '01020304',
            'taux_commission' => 10,
        ]);
        $loc = Locataire::create([
            'agence_id' => $gerant->agence_id,
            'nom' => 'Tenant J',
            'telephone' => '05060708',
        ]);
        $bien = Bien::create([
            'proprietaire_id' => $prop->id,
            'libelle' => 'Bureau J',
            'quartier' => 'Plateau',
            'loyer' => 250000,
        ]);
        $bail = Bail::create([
            'bien_id' => $bien->id,
            'locataire_id' => $loc->id,
            'loyer' => 250000,
            'caution' => 250000,
            'date_debut' => today()->startOfMonth()->toDateString(),
            'jour_echeance' => 5,
            'premier_mois_suivi' => today()->startOfMonth()->toDateString(),
        ]);

        // L'agent encaisse
        $this->actingAs($agent)->post('/paiements', [
            'bail_id' => $bail->id,
            'mois' => today()->format('Y-m'),
            'montant' => 250000,
            'mode' => 'especes',
            'paye_le' => today()->toDateString(),
        ])->assertRedirect('/paiements');

        $paiement = Paiement::firstOrFail();

        // Le gérant supprime le paiement
        $this->actingAs($gerant)->delete("/paiements/{$paiement->id}")->assertRedirect('/paiements');

        $this->assertTrue(JournalActivite::where('agence_id', $gerant->agence_id)->where('action', 'paiement.encaisse')->where('user_id', $agent->id)->exists());
        $this->assertTrue(JournalActivite::where('agence_id', $gerant->agence_id)->where('action', 'paiements.supprime')->where('user_id', $gerant->id)->exists());

        $this->actingAs($agent)->get('/journal')->assertForbidden();
        $this->actingAs($gerant)->get('/journal')
            ->assertOk()
            ->assertSee('paiement.encaisse')
            ->assertSee('paiements.supprime');
    }
}
