<?php

namespace Tests\Feature\Admin;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\EtapeParcours;
use App\Models\Parcours;
use App\Models\SalleJeu;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Support\CreatesPhase4Fixtures;

class AdminEtapeParcoursTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    protected Utilisateur $admin;
    protected Cours $cours;
    protected Parcours $parcours;
    protected SalleJeu $salle1;
    protected SalleJeu $salle2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->phase4User([
            'role' => 'ADMIN',
            'statutUtilisateur' => 1,
        ]);

        $this->cours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => 'PUBLIE',
        ]);

        $chapitre1 = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 1]);
        $chapitre2 = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 2]);

        $this->parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours Test Étapes',
            'statutParcours' => 'ACTIF',
        ]);

        $this->salle1 = SalleJeu::create([
            'idChapitre' => $chapitre1->idChapitre,
            'nomSalle' => 'Salle 1',
            'ordreSalleJeu' => 1,
            'typeSalle' => 'NIVEAU',
        ]);

        $this->salle2 = SalleJeu::create([
            'idChapitre' => $chapitre2->idChapitre,
            'nomSalle' => 'Salle 2',
            'ordreSalleJeu' => 2,
            'typeSalle' => 'NIVEAU',
        ]);
    }

    public function test_admin_can_add_room_to_parcours(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')->postJson("/api/admin/parcours/{$this->parcours->idParcours}/etapes", [
            'idSalle' => $this->salle1->idSalle,
            'ordreEtapeParcours' => 1,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.ordreEtapeParcours', 1)
            ->assertJsonPath('data.idSalle', $this->salle1->idSalle);

        $this->assertDatabaseHas('etape_parcours', [
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $this->salle1->idSalle,
            'ordreEtapeParcours' => 1,
        ]);
    }

    public function test_cannot_add_same_room_twice_to_same_parcours(): void
    {
        EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $this->salle1->idSalle,
            'ordreEtapeParcours' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')->postJson("/api/admin/parcours/{$this->parcours->idParcours}/etapes", [
            'idSalle' => $this->salle1->idSalle,
            'ordreEtapeParcours' => 2,
        ]);

        $response->assertStatus(422);
    }

    public function test_cannot_use_same_step_order_twice(): void
    {
        EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $this->salle1->idSalle,
            'ordreEtapeParcours' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')->postJson("/api/admin/parcours/{$this->parcours->idParcours}/etapes", [
            'idSalle' => $this->salle2->idSalle,
            'ordreEtapeParcours' => 1,
        ]);

        $response->assertStatus(422);
    }

    public function test_admin_can_reorder_step_and_delete(): void
    {
        $etape1 = EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $this->salle1->idSalle,
            'ordreEtapeParcours' => 1,
        ]);

        $etape2 = EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $this->salle2->idSalle,
            'ordreEtapeParcours' => 2,
        ]);

        // Déplacer etape1 en ordre 2
        $response = $this->actingAs($this->admin, 'sanctum')->putJson("/api/admin/parcours/{$this->parcours->idParcours}/etapes/{$etape1->idEtape}", [
            'ordreEtapeParcours' => 2,
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('etape_parcours', [
            'idEtape' => $etape1->idEtape,
            'ordreEtapeParcours' => 2,
        ]);
        $this->assertDatabaseHas('etape_parcours', [
            'idEtape' => $etape2->idEtape,
            'ordreEtapeParcours' => 1,
        ]);

        // Retirer etape2
        $delResponse = $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/admin/parcours/{$this->parcours->idParcours}/etapes/{$etape2->idEtape}");
        $delResponse->assertStatus(200);

        $this->assertDatabaseMissing('etape_parcours', [
            'idEtape' => $etape2->idEtape,
        ]);
    }

    public function test_step_cannot_be_updated_or_removed_through_another_parcours(): void
    {
        $autreParcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Autre parcours',
            'statutParcours' => 'ACTIF',
        ]);
        $etape = EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $this->salle1->idSalle,
            'ordreEtapeParcours' => 1,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/parcours/{$autreParcours->idParcours}/etapes/{$etape->idEtape}", [
                'ordreEtapeParcours' => 2,
            ])
            ->assertNotFound();
        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/parcours/{$autreParcours->idParcours}/etapes/{$etape->idEtape}")
            ->assertNotFound();

        $this->assertDatabaseHas('etape_parcours', [
            'idEtape' => $etape->idEtape,
            'idParcours' => $this->parcours->idParcours,
            'ordreEtapeParcours' => 1,
        ]);
    }
}
