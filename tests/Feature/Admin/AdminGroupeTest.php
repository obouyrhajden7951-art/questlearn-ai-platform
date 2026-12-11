<?php

namespace Tests\Feature\Admin;

use App\Models\AppartenanceGroupe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\Utilisateur;
use Tests\TestCase;

class AdminGroupeTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Cours $cours1;
    private Cours $cours2;
    private Parcours $parcoursCours1;
    private Parcours $parcoursCours2;
    private Groupe $groupe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Super',
            'email' => 'admin.groupe@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Student',
            'prenomUtilisateur' => 'Alpha',
            'email' => 'student.alpha@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->cours1 = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Introduction à l\'Algorithmique',
            'descriptionCours' => 'Bases de l\'algorithmique',
            'statutCours' => 'PUBLIE',
        ]);

        $this->cours2 = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Bases de Données Relationnelles',
            'descriptionCours' => 'Modélisation et SQL',
            'statutCours' => 'PUBLIE',
        ]);

        $this->parcoursCours1 = Parcours::create([
            'idCours' => $this->cours1->idCours,
            'nomParcours' => 'Parcours Débutant Algo',
            'descriptionParcours' => 'Quêtes niveau 1',
            'statutParcours' => 'ACTIF',
        ]);

        $this->parcoursCours2 = Parcours::create([
            'idCours' => $this->cours2->idCours,
            'nomParcours' => 'Parcours SQL Avancé',
            'descriptionParcours' => 'Quêtes BDD',
            'statutParcours' => 'ACTIF',
        ]);

        $this->groupe = Groupe::create([
            'idCours' => $this->cours1->idCours,
            'idParcours' => $this->parcoursCours1->idParcours,
            'nomGroupe' => 'Groupe Gryffindor',
            'descriptionGroupe' => 'Premier groupe d\'algo',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);
    }

    /**
     * 6. Un ADMIN peut créer un groupe avec un cours et un parcours cohérents.
     */
    public function test_admin_can_create_group_with_coherent_course_and_parcours(): void
    {
        $payload = [
            'idCours' => $this->cours1->idCours,
            'idParcours' => $this->parcoursCours1->idParcours,
            'nomGroupe' => 'Groupe Ravenclaw',
            'descriptionGroupe' => 'Groupe des stratèges',
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/groupes', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Groupe créé avec succès',
                'groupe' => [
                    'nomGroupe' => 'Groupe Ravenclaw',
                    'statutGroupe' => 'ACTIF',
                    'cours' => [
                        'idCours' => $this->cours1->idCours,
                    ],
                    'parcours' => [
                        'idParcours' => $this->parcoursCours1->idParcours,
                    ],
                ],
            ]);

        $this->assertDatabaseHas('groupe', [
            'nomGroupe' => 'Groupe Ravenclaw',
            'idCours' => $this->cours1->idCours,
            'idParcours' => $this->parcoursCours1->idParcours,
            'statutGroupe' => 'ACTIF',
        ]);
    }

    public function test_admin_can_list_view_and_update_group_details(): void
    {
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        $listResponse = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/groupes');

        $listResponse->assertOk()
            ->assertJsonFragment([
                'idGroupe' => $this->groupe->idGroupe,
                'nomGroupe' => 'Groupe Gryffindor',
                'nombreEtudiantsActifs' => 1,
            ]);

        $detailResponse = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/groupes/{$this->groupe->idGroupe}");

        $detailResponse->assertOk()
            ->assertJsonPath('groupe.cours.idCours', $this->cours1->idCours)
            ->assertJsonPath('groupe.parcours.idParcours', $this->parcoursCours1->idParcours)
            ->assertJsonPath('groupe.nombreEtudiantsActifs', 1)
            ->assertJsonMissingPath('groupe.etudiantsActifs.0.motDePasse')
            ->assertDontSee('StudentSecret123');

        $incoherentUpdate = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/groupes/{$this->groupe->idGroupe}", [
                'idCours' => $this->cours2->idCours,
            ]);

        $incoherentUpdate->assertUnprocessable()
            ->assertJsonValidationErrors(['idParcours']);

        $updateResponse = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/groupes/{$this->groupe->idGroupe}", [
                'nomGroupe' => 'Groupe mis à jour',
                'descriptionGroupe' => 'Description mise à jour',
                'statutGroupe' => Groupe::STATUT_INACTIF,
            ]);

        $updateResponse->assertOk()
            ->assertJsonPath('groupe.nomGroupe', 'Groupe mis à jour')
            ->assertJsonPath('groupe.statutGroupe', Groupe::STATUT_INACTIF);

        $this->assertDatabaseHas('groupe', [
            'idGroupe' => $this->groupe->idGroupe,
            'nomGroupe' => 'Groupe mis à jour',
            'statutGroupe' => Groupe::STATUT_INACTIF,
        ]);
    }

    /**
     * 7. Un parcours appartenant à un autre cours est refusé (422 Unprocessable Entity - RG-10).
     */
    public function test_group_creation_fails_when_parcours_does_not_belong_to_cours(): void
    {
        $payload = [
            'idCours' => $this->cours1->idCours,
            'idParcours' => $this->parcoursCours2->idParcours, // Belongs to cours2, not cours1!
            'nomGroupe' => 'Incoherent Group',
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/groupes', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['idParcours']);
    }

    /**
     * 8. Un ADMIN peut affecter un étudiant à un groupe.
     */
    public function test_admin_can_assign_student_to_group(): void
    {
        $payload = [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/groupes/{$this->groupe->idGroupe}/etudiants", $payload);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Étudiant affecté au groupe avec succès',
                'appartenance' => [
                    'idUtilisateur' => $this->etudiant->idUtilisateur,
                    'idGroupe' => $this->groupe->idGroupe,
                    'statutAppartenanceGroupe' => 'ACTIF',
                ],
            ]);

        $this->assertDatabaseHas('appartenance_groupe', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);
    }

    public function test_assignment_rejects_non_students_and_inactive_groups(): void
    {
        $adminResponse = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/groupes/{$this->groupe->idGroupe}/etudiants", [
                'idUtilisateur' => $this->admin->idUtilisateur,
            ]);

        $adminResponse->assertUnprocessable()
            ->assertJsonValidationErrors(['idUtilisateur']);

        $inactiveGroup = Groupe::create([
            'idCours' => $this->cours1->idCours,
            'idParcours' => $this->parcoursCours1->idParcours,
            'nomGroupe' => 'Groupe inactif',
            'statutGroupe' => Groupe::STATUT_INACTIF,
        ]);

        $inactiveResponse = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/groupes/{$inactiveGroup->idGroupe}/etudiants", [
                'idUtilisateur' => $this->etudiant->idUtilisateur,
            ]);

        $inactiveResponse->assertUnprocessable()
            ->assertJsonValidationErrors(['idGroupe']);

        $this->assertDatabaseCount('appartenance_groupe', 0);
    }

    /**
     * 9. Un étudiant ne peut pas avoir deux appartenances actives (409 Conflict).
     */
    public function test_student_cannot_have_two_active_memberships(): void
    {
        // First assignment
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        $groupe2 = Groupe::create([
            'idCours' => $this->cours1->idCours,
            'idParcours' => $this->parcoursCours1->idParcours,
            'nomGroupe' => 'Deuxième Groupe',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        // Attempting to assign again while first is active
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/groupes/{$groupe2->idGroupe}/etudiants", [
                'idUtilisateur' => $this->etudiant->idUtilisateur,
            ]);

        $response->assertStatus(409)
            ->assertJsonStructure(['message']);
    }

    /**
     * 10. Le retrait d'un étudiant conserve son historique.
     */
    public function test_removing_student_from_group_preserves_history(): void
    {
        $appartenance = AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/groupes/{$this->groupe->idGroupe}/etudiants/{$this->etudiant->idUtilisateur}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Étudiant retiré du groupe avec succès (historique conservé)',
            ]);

        $appartenance->refresh();
        $this->assertEquals(AppartenanceGroupe::STATUT_TERMINE, $appartenance->statutAppartenanceGroupe);
        $this->assertNotNull($appartenance->dateFinAppartenanceGroupe);

        // Verify row still exists in DB
        $this->assertDatabaseCount('appartenance_groupe', 1);
        $this->assertGreaterThan(
            $appartenance->dateDebutAppartenanceGroupe->getTimestamp(),
            $appartenance->dateFinAppartenanceGroupe->getTimestamp(),
        );
    }

    public function test_removing_non_student_membership_is_rejected(): void
    {
        $adminMembership = AppartenanceGroupe::create([
            'idUtilisateur' => $this->admin->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/groupes/{$this->groupe->idGroupe}/etudiants/{$this->admin->idUtilisateur}");

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['idUtilisateur']);

        $this->assertDatabaseHas('appartenance_groupe', [
            'idAppartenance' => $adminMembership->idAppartenance,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);
    }

    public function test_student_cannot_create_or_change_groups_or_memberships(): void
    {
        $responseCreate = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/admin/groupes', [
                'idCours' => $this->cours1->idCours,
                'idParcours' => $this->parcoursCours1->idParcours,
                'nomGroupe' => 'Non autorisé',
            ]);
        $responseCreate->assertForbidden();

        $responseUpdate = $this->actingAs($this->etudiant, 'sanctum')
            ->putJson("/api/admin/groupes/{$this->groupe->idGroupe}", [
                'nomGroupe' => 'Modification interdite',
            ]);
        $responseUpdate->assertForbidden();

        $responseAssignment = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/admin/groupes/{$this->groupe->idGroupe}/etudiants", [
                'idUtilisateur' => $this->etudiant->idUtilisateur,
            ]);
        $responseAssignment->assertForbidden();

        $responseRemoval = $this->actingAs($this->etudiant, 'sanctum')
            ->deleteJson("/api/admin/groupes/{$this->groupe->idGroupe}/etudiants/{$this->etudiant->idUtilisateur}");
        $responseRemoval->assertForbidden();
    }

    /**
     * 11. Le changement de groupe termine l'ancienne appartenance et crée la nouvelle.
     */
    public function test_changing_group_terminates_previous_active_membership_and_creates_new_one(): void
    {
        $oldMembership = AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        $groupeTarget = Groupe::create([
            'idCours' => $this->cours1->idCours,
            'idParcours' => $this->parcoursCours1->idParcours,
            'nomGroupe' => 'Nouveau Groupe Cible',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/etudiants/{$this->etudiant->idUtilisateur}/changer-groupe", [
                'idGroupe' => $groupeTarget->idGroupe,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Groupe de l\'étudiant modifié avec succès',
                'appartenance' => [
                    'idUtilisateur' => $this->etudiant->idUtilisateur,
                    'idGroupe' => $groupeTarget->idGroupe,
                    'statutAppartenanceGroupe' => 'ACTIF',
                ],
            ]);

        $oldMembership->refresh();
        $this->assertEquals(AppartenanceGroupe::STATUT_TERMINE, $oldMembership->statutAppartenanceGroupe);
        $this->assertNotNull($oldMembership->dateFinAppartenanceGroupe);

        // Verify total memberships in DB is 2 (history preserved)
        $this->assertDatabaseCount('appartenance_groupe', 2);

        // Verify only 1 active membership exists
        $activeCount = AppartenanceGroupe::where('idUtilisateur', $this->etudiant->idUtilisateur)
            ->where('statutAppartenanceGroupe', 'ACTIF')
            ->count();
        $this->assertEquals(1, $activeCount);
    }
}
