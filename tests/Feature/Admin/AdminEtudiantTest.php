<?php

namespace Tests\Feature\Admin;

use App\Models\Utilisateur;
use App\Models\AppartenanceGroupe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Parcours;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminEtudiantTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Super',
            'email' => 'admin@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Student',
            'prenomUtilisateur' => 'Regular',
            'email' => 'regular@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);
    }

    /**
     * 1. Un ADMIN peut créer un étudiant.
     * 4. Le mot de passe est bien hashé.
     * 5. Le rôle attribué est toujours ETUDIANT.
     */
    public function test_admin_can_create_student_with_hashed_password_and_etudiant_role(): void
    {
        $payload = [
            'nomUtilisateur' => 'Ben Ali',
            'prenomUtilisateur' => 'Sami',
            'email' => 'sami.benali@example.com',
            'motDePasse' => 'SecurePass2026!',
            'role' => 'ADMIN', // Injection attempt must be ignored
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/etudiants', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Étudiant créé avec succès',
                'etudiant' => [
                    'nomUtilisateur' => 'Ben Ali',
                    'prenomUtilisateur' => 'Sami',
                    'email' => 'sami.benali@example.com',
                    'role' => 'ETUDIANT',
                    'statutUtilisateur' => true,
                ],
            ])
            ->assertJsonMissing(['motDePasse']);

        $response->assertJsonMissingPath('etudiant.motDePasse')
            ->assertDontSee('SecurePass2026!');

        $user = Utilisateur::where('email', 'sami.benali@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals(Utilisateur::ROLE_ETUDIANT, $user->role);
        $this->assertTrue(Hash::check('SecurePass2026!', $user->motDePasse));
        $this->assertNotEquals('SecurePass2026!', $user->motDePasse);
    }

    /**
     * 2. Un étudiant ne peut pas créer un autre étudiant (403 Forbidden).
     */
    public function test_student_cannot_create_another_student(): void
    {
        $payload = [
            'nomUtilisateur' => 'Hacker',
            'prenomUtilisateur' => 'Bad',
            'email' => 'bad@example.com',
            'motDePasse' => 'SecurePass2026!',
        ];

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/admin/etudiants', $payload);

        $response->assertStatus(403);

        $listResponse = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/admin/etudiants');
        $listResponse->assertForbidden();

        $updateResponse = $this->actingAs($this->etudiant, 'sanctum')
            ->putJson("/api/admin/etudiants/{$this->etudiant->idUtilisateur}", [
                'nomUtilisateur' => 'Tentative',
            ]);
        $updateResponse->assertForbidden();
    }

    public function test_unauthenticated_requests_cannot_manage_students(): void
    {
        $this->getJson('/api/admin/etudiants')->assertUnauthorized();

        $this->postJson('/api/admin/etudiants', [
            'nomUtilisateur' => 'No',
            'prenomUtilisateur' => 'Auth',
            'email' => 'no-auth@example.com',
            'motDePasse' => 'Password123',
        ])->assertUnauthorized();
    }

    /**
     * 3. Un email déjà utilisé est refusé (422 Unprocessable Entity).
     */
    public function test_creating_student_with_duplicate_email_is_rejected(): void
    {
        $payload = [
            'nomUtilisateur' => 'Duplicate',
            'prenomUtilisateur' => 'User',
            'email' => 'regular@questlearn.ai', // Already exists
            'motDePasse' => 'SecurePass2026!',
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/etudiants', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_student_creation_validates_required_and_formatted_fields(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/etudiants', [
                'nomUtilisateur' => 'Incomplete',
                'email' => 'not-an-email',
                'motDePasse' => 'short',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['prenomUtilisateur', 'email', 'motDePasse']);
    }

    /**
     * Test admin can list students with pagination and search.
     */
    public function test_admin_can_list_students_with_search_and_pagination(): void
    {
        foreach ([1, 2] as $index) {
            Utilisateur::create([
                'nomUtilisateur' => "Regular {$index}",
                'prenomUtilisateur' => 'Other',
                'email' => "regular{$index}@questlearn.ai",
                'motDePasse' => 'StudentSecret123',
                'role' => Utilisateur::ROLE_ETUDIANT,
                'statutUtilisateur' => 1,
            ]);
        }
        $inactiveStudent = Utilisateur::create([
            'nomUtilisateur' => 'Inactive',
            'prenomUtilisateur' => 'Student',
            'email' => 'inactive.student@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 0,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/etudiants?search=Regular&per_page=1&page=1');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 3);

        $secondPage = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/etudiants?search=Regular&per_page=1&page=2');

        $secondPage->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonMissing(['email' => $response->json('data.0.email')]);

        $inactiveFilter = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/etudiants?statut=0');

        $inactiveFilter->assertOk()
            ->assertJsonFragment([
                'idUtilisateur' => $inactiveStudent->idUtilisateur,
                'statutUtilisateur' => false,
            ])
            ->assertJsonMissing(['email' => 'regular@questlearn.ai']);
    }

    public function test_admin_can_search_students_by_name_and_email(): void
    {
        $target = Utilisateur::create([
            'nomUtilisateur' => 'RechercheNom',
            'prenomUtilisateur' => 'RecherchePrenom',
            'email' => 'recherche-email@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        foreach (['RechercheNom', 'RecherchePrenom', 'recherche-email'] as $term) {
            $response = $this->actingAs($this->admin, 'sanctum')
                ->getJson('/api/admin/etudiants?search=' . urlencode($term));

            $response->assertOk()
                ->assertJsonFragment(['idUtilisateur' => $target->idUtilisateur]);
        }
    }

    public function test_admin_can_view_student_detail_with_group_history_without_password(): void
    {
        $cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours de détail',
            'statutCours' => 'PUBLIE',
        ]);
        $parcours = Parcours::create([
            'idCours' => $cours->idCours,
            'nomParcours' => 'Parcours de détail',
            'statutParcours' => 'ACTIF',
        ]);
        $groupe = Groupe::create([
            'idCours' => $cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe de détail',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $groupe->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/etudiants/{$this->etudiant->idUtilisateur}");

        $response->assertOk()
            ->assertJsonPath('etudiant.groupeActuel.idGroupe', $groupe->idGroupe)
            ->assertJsonPath('etudiant.groupeActuel.nomGroupe', 'Groupe de détail')
            ->assertJsonMissingPath('etudiant.motDePasse')
            ->assertDontSee('StudentSecret123');
    }

    /**
     * Test admin can update student details.
     */
    public function test_admin_can_update_student_details_without_modifying_role(): void
    {
        $originalPasswordHash = $this->etudiant->motDePasse;

        $payload = [
            'nomUtilisateur' => 'UpdatedNom',
            'prenomUtilisateur' => 'UpdatedPrenom',
            'email' => 'updated.student@questlearn.ai',
            'role' => 'ADMIN', // Must be ignored
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/etudiants/{$this->etudiant->idUtilisateur}", $payload);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Étudiant mis à jour avec succès',
                'etudiant' => [
                    'nomUtilisateur' => 'UpdatedNom',
                    'prenomUtilisateur' => 'UpdatedPrenom',
                    'email' => 'updated.student@questlearn.ai',
                    'role' => 'ETUDIANT',
                ],
            ])
            ->assertJsonMissingPath('etudiant.motDePasse');

        $this->etudiant->refresh();
        $this->assertEquals(Utilisateur::ROLE_ETUDIANT, $this->etudiant->role);
        $this->assertSame($originalPasswordHash, $this->etudiant->motDePasse);
        $this->assertTrue(Hash::check('StudentSecret123', $this->etudiant->motDePasse));

        $duplicateEmailResponse = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/etudiants/{$this->etudiant->idUtilisateur}", [
                'email' => 'admin@questlearn.ai',
            ]);

        $duplicateEmailResponse->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    /**
     * Test admin can activate and deactivate a student.
     */
    public function test_admin_can_toggle_student_status(): void
    {
        // Deactivate student
        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/etudiants/{$this->etudiant->idUtilisateur}/statut", [
                'statutUtilisateur' => 0,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('etudiant.statutUtilisateur', false);

        $this->etudiant->refresh();
        $this->assertFalse($this->etudiant->isActive());

        // Reactivate student
        $responseReactivate = $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/etudiants/{$this->etudiant->idUtilisateur}/statut", [
                'statutUtilisateur' => 1,
            ]);

        $responseReactivate->assertStatus(200)
            ->assertJsonPath('etudiant.statutUtilisateur', true);
    }

    public function test_admin_can_filter_students_by_group(): void
    {
        $cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours filtre groupe',
            'statutCours' => 'PUBLIE',
        ]);
        $parcours = Parcours::create([
            'idCours' => $cours->idCours,
            'nomParcours' => 'Parcours filtre groupe',
            'statutParcours' => 'ACTIF',
        ]);
        $groupe = Groupe::create([
            'idCours' => $cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe filtre',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $groupe->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/etudiants?idGroupe={$groupe->idGroupe}");

        $response->assertOk()
            ->assertJsonFragment([
                'idUtilisateur' => $this->etudiant->idUtilisateur,
                'email' => 'regular@questlearn.ai',
            ])
            ->assertJsonPath('meta.total', 1);

        $otherGroup = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/etudiants?idGroupe=99999');

        $otherGroup->assertOk()->assertJsonPath('meta.total', 0);
    }
}
