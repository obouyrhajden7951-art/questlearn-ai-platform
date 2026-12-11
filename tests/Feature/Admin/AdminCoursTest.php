<?php

namespace Tests\Feature\Admin;

use App\Models\Cours;
use App\Models\Utilisateur;
use Tests\TestCase;

class AdminCoursTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Pedago',
            'email' => 'admin.cours@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Student',
            'prenomUtilisateur' => 'User',
            'email' => 'student.cours@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);
    }

    /**
     * 1. Création d'un cours par ADMIN.
     * 3. Affectation automatique du créateur connecté.
     */
    public function test_admin_can_create_course_with_automatic_creator_assignment(): void
    {
        $payload = [
            'titreCours' => 'Algorithmes et Structures de Données',
            'descriptionCours' => 'Apprentissage des piles, files et graphes.',
            'idUtilisateurCreateur' => 999, // Must be ignored, should take $this->admin->idUtilisateur
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/cours', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Cours créé avec succès',
                'cours' => [
                    'titreCours' => 'Algorithmes et Structures de Données',
                    'statutCours' => 'BROUILLON',
                    'createur' => [
                        'idUtilisateur' => $this->admin->idUtilisateur,
                    ],
                ],
            ]);

        $this->assertDatabaseHas('cours', [
            'titreCours' => 'Algorithmes et Structures de Données',
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => 'BROUILLON',
        ]);
    }

    /**
     * 2. Refus de création par ETUDIANT (403 Forbidden).
     */
    public function test_student_cannot_create_course(): void
    {
        $payload = [
            'titreCours' => 'Cours Frauduleux',
        ];

        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/admin/cours', $payload);

        $response->assertStatus(403);
    }

    /**
     * 4. Publication et archivage d'un cours.
     */
    public function test_admin_can_publish_and_archive_course(): void
    {
        $cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Bases de PHP 8.3',
            'statutCours' => Cours::STATUT_BROUILLON,
        ]);

        // Publish
        $publishResponse = $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/cours/{$cours->idCours}/publier");

        $publishResponse->assertStatus(200)
            ->assertJsonPath('cours.statutCours', 'PUBLIE');

        $cours->refresh();
        $this->assertEquals(Cours::STATUT_PUBLIE, $cours->statutCours);

        // Archive
        $archiveResponse = $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/cours/{$cours->idCours}/archiver");

        $archiveResponse->assertStatus(200)
            ->assertJsonPath('cours.statutCours', 'ARCHIVE');

        $cours->refresh();
        $this->assertEquals(Cours::STATUT_ARCHIVE, $cours->statutCours);
    }

    /**
     * 14. Protection des routes administrateur.
     */
    public function test_unauthenticated_request_cannot_access_admin_course_routes(): void
    {
        $response = $this->getJson('/api/admin/cours');
        $response->assertStatus(401);
    }

    /**
     * Test admin can list, search, and filter courses.
     */
    public function test_admin_can_list_and_search_courses(): void
    {
        Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Intelligence Artificielle',
            'statutCours' => 'PUBLIE',
        ]);

        Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Développement Web',
            'statutCours' => 'BROUILLON',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/cours?search=Intelligence&statut=PUBLIE');

        $response->assertStatus(200)
            ->assertJsonFragment(['titreCours' => 'Intelligence Artificielle'])
            ->assertJsonMissing(['titreCours' => 'Développement Web']);
    }

    /**
     * Test admin can update course.
     */
    public function test_admin_can_update_course(): void
    {
        $cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Ancien Titre',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/cours/{$cours->idCours}", [
                'titreCours' => 'Nouveau Titre',
                'descriptionCours' => 'Nouvelle description',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('cours.titreCours', 'Nouveau Titre');

        $cours->refresh();
        $this->assertEquals('Nouveau Titre', $cours->titreCours);
    }
}
