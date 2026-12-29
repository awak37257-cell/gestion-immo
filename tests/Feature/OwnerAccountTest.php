<?php

namespace Tests\Feature;

use App\Models\Agence;
use App\Models\Bail;
use App\Models\Bien;
use App\Models\Locataire;
use App\Models\Proprietaire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_not_available(): void
    {
        $this->get('/inscription')->assertNotFound();
        $this->post('/inscription')->assertNotFound();
    }

    public function test_owner_only_sees_owned_properties_and_new_property_is_auto_linked(): void
    {
        $agency = Agence::create(['abonne_jusqu_au' => today()->addDays(30), 
            'nom' => 'Awa',
            'telephone' => '+221770000000',
            'type' => 'proprietaire',
        ]);
        $owner = Proprietaire::create([
            'agence_id' => $agency->id,
            'nom' => 'Awa Konaté',
            'telephone' => '+221770000000',
            'taux_commission' => 0,
        ]);
        $otherOwner = Proprietaire::create([
            'agence_id' => $agency->id,
            'nom' => 'Autre propriétaire',
            'telephone' => '+221780000000',
            'taux_commission' => 10,
        ]);
        $user = User::factory()->create([
            'agence_id' => $agency->id,
            'proprietaire_id' => $owner->id,
            'role' => 'gerant',
        ]);

        $ownedBien = Bien::create([
            'proprietaire_id' => $owner->id,
            'libelle' => 'Appartement Cocody',
            'quartier' => 'Cocody',
            'loyer' => 320000,
        ]);
        Bien::create([
            'proprietaire_id' => $otherOwner->id,
            'libelle' => 'Villa Mermoz',
            'quartier' => 'Mermoz',
            'loyer' => 450000,
        ]);

        $this->actingAs($user)
            ->get('/accueil')
            ->assertOk()
            ->assertDontSee('Propriétaires');

        $this->actingAs($user)
            ->get('/biens')
            ->assertOk()
            ->assertSee('Appartement Cocody')
            ->assertDontSee('Villa Mermoz');

        $this->actingAs($user)
            ->post('/biens', [
                'libelle' => 'Appartement Almadies',
                'quartier' => 'Almadies',
                'loyer' => 275000,
            ])
            ->assertRedirect('/biens');

        $this->assertDatabaseHas('biens', [
            'proprietaire_id' => $owner->id,
            'libelle' => 'Appartement Almadies',
        ]);
        $this->assertNotNull($ownedBien->id);
    }

    public function test_owner_can_switch_to_agency_without_moving_existing_data(): void
    {
        $agency = Agence::create(['abonne_jusqu_au' => today()->addDays(30), 
            'nom' => 'Awa',
            'telephone' => '+221770000000',
            'type' => 'proprietaire',
        ]);
        $owner = Proprietaire::create([
            'agence_id' => $agency->id,
            'nom' => 'Awa Konaté',
            'telephone' => '+221770000000',
            'taux_commission' => 0,
        ]);
        $bien = Bien::create([
            'proprietaire_id' => $owner->id,
            'libelle' => 'Appartement Cocody',
            'quartier' => 'Cocody',
            'loyer' => 320000,
        ]);
        $user = User::factory()->create([
            'agence_id' => $agency->id,
            'proprietaire_id' => $owner->id,
            'role' => 'gerant',
        ]);

        $this->actingAs($user)
            ->post('/parametres/type', ['type' => 'agence'])
            ->assertRedirect('/parametres');

        $this->assertSame('agence', $agency->fresh()->type);
        $this->assertSame($owner->id, $bien->fresh()->proprietaire_id);

        $this->actingAs($user)
            ->get('/accueil')
            ->assertOk()
            ->assertSee('Propriétaires');
    }
}
