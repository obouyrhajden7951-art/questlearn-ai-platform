<?php

namespace Tests\Feature\Admin;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Lecon;
use App\Models\Ressource;
use App\Models\Utilisateur;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminLeconTest extends TestCase
{
    private Utilisateur $admin;
    private Chapitre $chapitre;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Lecon',
            'email' => 'admin.lecon@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours pour Leçons',
        ]);

        $this->chapitre = Chapitre::create([
            'idCours' => $cours->idCours,
            'titreChapitre' => 'Chapitre Test',
            'ordreChapitre' => 1,
        ]);
    }

    /**
     * 7. Création d'une leçon.
     */
    public function test_admin_can_create_lesson(): void
    {
        $payload = [
            'titreLecon' => 'Leçon 1 : Variables et Constantes',
            'contenuLecon' => 'Contenu textuel détaillé...',
            'ordreLecon' => 1,
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitre->idChapitre}/lecons", $payload);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Leçon créée avec succès',
                'lecon' => [
                    'titreLecon' => 'Leçon 1 : Variables et Constantes',
                    'ordreLecon' => 1,
                ],
            ]);

        $this->assertDatabaseHas('lecon', [
            'idChapitre' => $this->chapitre->idChapitre,
            'titreLecon' => 'Leçon 1 : Variables et Constantes',
            'ordreLecon' => 1,
        ]);
    }

    public function test_lesson_creation_rejects_nonexistent_chapter(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/chapitres/999999/lecons', [
                'titreLecon' => 'Leçon orpheline',
                'ordreLecon' => 1,
            ]);

        $response->assertNotFound();
    }

    /**
     * 8. Refus de deux leçons ayant le même ordre dans un chapitre (422 Unprocessable Entity).
     */
    public function test_duplicate_lesson_order_in_same_chapter_is_rejected(): void
    {
        Lecon::create([
            'idChapitre' => $this->chapitre->idChapitre,
            'titreLecon' => 'Leçon Existante',
            'ordreLecon' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/chapitres/{$this->chapitre->idChapitre}/lecons", [
                'titreLecon' => 'Leçon Avec Ordre Identique',
                'ordreLecon' => 1,
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);
    }

    /**
     * Test admin can list lessons sorted by order.
     */
    public function test_admin_can_list_lessons_sorted_by_order(): void
    {
        Lecon::create([
            'idChapitre' => $this->chapitre->idChapitre,
            'titreLecon' => 'Leçon 2',
            'ordreLecon' => 2,
        ]);

        Lecon::create([
            'idChapitre' => $this->chapitre->idChapitre,
            'titreLecon' => 'Leçon 1',
            'ordreLecon' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/chapitres/{$this->chapitre->idChapitre}/lecons");

        $response->assertStatus(200)
            ->assertJsonPath('lecons.0.ordreLecon', 1)
            ->assertJsonPath('lecons.1.ordreLecon', 2);
    }

    /**
     * Test admin can update and delete a lesson.
     */
    public function test_admin_can_update_and_delete_lesson(): void
    {
        $lecon = Lecon::create([
            'idChapitre' => $this->chapitre->idChapitre,
            'titreLecon' => 'Ancien Titre Leçon',
            'ordreLecon' => 1,
        ]);

        $updateResponse = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/lecons/{$lecon->idLecon}", [
                'titreLecon' => 'Nouveau Titre Leçon',
            ]);

        $updateResponse->assertStatus(200)
            ->assertJsonPath('lecon.titreLecon', 'Nouveau Titre Leçon');

        $deleteResponse = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/lecons/{$lecon->idLecon}");

        $deleteResponse->assertStatus(200);

        $this->assertDatabaseMissing('lecon', [
            'idLecon' => $lecon->idLecon,
        ]);
    }

    public function test_deleting_lesson_removes_resource_row_and_unused_file(): void
    {
        Storage::fake('local');
        $lecon = Lecon::create([
            'idChapitre' => $this->chapitre->idChapitre,
            'titreLecon' => 'Leçon avec ressource',
            'ordreLecon' => 1,
        ]);
        $file = UploadedFile::fake()->create('support.pdf', 100, 'application/pdf');
        $path = $file->store('ressources_pedagogiques', 'local');
        $ressource = Ressource::create([
            'idLecon' => $lecon->idLecon,
            'titreRessource' => 'Support',
            'typeRessource' => 'PDF',
            'cheminFichier' => $path,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/lecons/{$lecon->idLecon}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('ressource', ['idRessource' => $ressource->idRessource]);
        Storage::disk('local')->assertMissing($path);
    }
}
