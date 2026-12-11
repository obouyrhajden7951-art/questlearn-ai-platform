<?php

namespace Tests\Feature\Admin;

use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Support\CreatesPhase4Fixtures;

class AdminParcoursTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    protected Utilisateur $admin;
    protected Cours $cours;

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
    }

    public function test_admin_can_create_parcours(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/parcours', [
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours Aventure Débutant',
            'descriptionParcours' => 'Un parcours pour s\'initier à l\'informatique.',
            'statutParcours' => 'BROUILLON',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nomParcours', 'Parcours Aventure Débutant')
            ->assertJsonPath('data.statutParcours', 'BROUILLON');

        $this->assertDatabaseHas('parcours', [
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours Aventure Débutant',
            'statutParcours' => 'BROUILLON',
        ]);
    }

    public function test_admin_can_list_parcours(): void
    {
        Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours 1',
            'statutParcours' => 'ACTIF',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')->getJson('/api/admin/parcours');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['data', 'links', 'meta' => ['current_page', 'total']]]);
    }

    public function test_admin_can_view_parcours_details(): void
    {
        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours Détails',
            'statutParcours' => 'ACTIF',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')->getJson("/api/admin/parcours/{$parcours->idParcours}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.idParcours', $parcours->idParcours)
            ->assertJsonPath('data.nomParcours', 'Parcours Détails');
    }

    public function test_admin_can_update_parcours(): void
    {
        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Ancien Nom',
            'statutParcours' => 'BROUILLON',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')->putJson("/api/admin/parcours/{$parcours->idParcours}", [
            'nomParcours' => 'Nouveau Nom',
            'statutParcours' => 'ACTIF',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nomParcours', 'Nouveau Nom')
            ->assertJsonPath('data.statutParcours', 'ACTIF');

        $this->assertDatabaseHas('parcours', [
            'idParcours' => $parcours->idParcours,
            'nomParcours' => 'Nouveau Nom',
            'statutParcours' => 'ACTIF',
        ]);
    }

    public function test_student_cannot_manage_parcours(): void
    {
        $etudiant = $this->phase4User([
            'role' => 'ETUDIANT',
            'statutUtilisateur' => 1,
        ]);

        $response = $this->actingAs($etudiant, 'sanctum')->postJson('/api/admin/parcours', [
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Hack Parcours',
        ]);

        $response->assertStatus(403);
    }

    public function test_parcours_creation_rejects_nonexistent_course(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/parcours', [
                'idCours' => 999999,
                'nomParcours' => 'Parcours invalide',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['idCours']);
    }

    public function test_parcours_cannot_be_deleted_while_a_group_uses_it(): void
    {
        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours affecté',
            'statutParcours' => 'ACTIF',
        ]);
        Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe affecté',
            'statutGroupe' => 'ACTIF',
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/parcours/{$parcours->idParcours}")
            ->assertStatus(422);

        $this->assertDatabaseHas('parcours', ['idParcours' => $parcours->idParcours]);
    }

    public function test_admin_can_delete_an_unused_parcours(): void
    {
        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours supprimable',
            'statutParcours' => 'BROUILLON',
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/parcours/{$parcours->idParcours}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('parcours', ['idParcours' => $parcours->idParcours]);
    }
}
