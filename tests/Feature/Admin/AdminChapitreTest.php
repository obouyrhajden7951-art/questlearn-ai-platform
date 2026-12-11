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

class AdminChapitreTest extends TestCase
{
    private Utilisateur $admin;
    private Cours $cours;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Chapitre',
            'email' => 'admin.chapitre@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Test Chapitres',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);
    }

    /**
     * 5. Création d'un chapitre.
     */
    public function test_admin_can_create_chapter(): void
    {
        $payload = [
            'titreChapitre' => 'Chapitre 1 : Introduction',
            'descriptionChapitre' => 'Notions fondamentales',
            'ordreChapitre' => 1,
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/cours/{$this->cours->idCours}/chapitres", $payload);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Chapitre créé avec succès',
                'chapitre' => [
                    'titreChapitre' => 'Chapitre 1 : Introduction',
                    'ordreChapitre' => 1,
                ],
            ]);

        $this->assertDatabaseHas('chapitre', [
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Chapitre 1 : Introduction',
            'ordreChapitre' => 1,
        ]);
    }

    public function test_chapter_creation_rejects_nonexistent_course(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/cours/999999/chapitres', [
                'titreChapitre' => 'Chapitre orphelin',
                'ordreChapitre' => 1,
            ]);

        $response->assertNotFound();
    }

    /**
     * 6. Refus de deux chapitres ayant le même ordre dans un cours (422 Unprocessable Entity).
     */
    public function test_duplicate_chapter_order_in_same_course_is_rejected(): void
    {
        // First chapter
        Chapitre::create([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Chapitre Initial',
            'ordreChapitre' => 1,
        ]);

        // Second chapter with same order = 1
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/cours/{$this->cours->idCours}/chapitres", [
                'titreChapitre' => 'Chapitre En Conflit',
                'ordreChapitre' => 1,
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);
    }

    /**
     * Test admin can list chapters sorted by order.
     */
    public function test_admin_can_list_chapters_sorted_by_order(): void
    {
        Chapitre::create([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Chapitre 2',
            'ordreChapitre' => 2,
        ]);

        Chapitre::create([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Chapitre 1',
            'ordreChapitre' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/cours/{$this->cours->idCours}/chapitres");

        $response->assertStatus(200)
            ->assertJsonPath('chapitres.0.ordreChapitre', 1)
            ->assertJsonPath('chapitres.1.ordreChapitre', 2);
    }

    /**
     * Test admin can update and delete a chapter.
     */
    public function test_admin_can_update_and_delete_chapter(): void
    {
        $chapitre = Chapitre::create([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Chapitre Ancien',
            'ordreChapitre' => 1,
        ]);

        $updateResponse = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/chapitres/{$chapitre->idChapitre}", [
                'titreChapitre' => 'Chapitre Mis à Jour',
            ]);

        $updateResponse->assertStatus(200)
            ->assertJsonPath('chapitre.titreChapitre', 'Chapitre Mis à Jour');

        $deleteResponse = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/chapitres/{$chapitre->idChapitre}");

        $deleteResponse->assertStatus(200);

        $this->assertDatabaseMissing('chapitre', [
            'idChapitre' => $chapitre->idChapitre,
        ]);
    }

    public function test_deleting_chapter_removes_descendants_and_unused_resource_files(): void
    {
        Storage::fake('local');
        $chapitre = Chapitre::create([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Chapitre avec contenu',
            'ordreChapitre' => 1,
        ]);
        $lecon = Lecon::create([
            'idChapitre' => $chapitre->idChapitre,
            'titreLecon' => 'Leçon à supprimer',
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
            ->deleteJson("/api/admin/chapitres/{$chapitre->idChapitre}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('lecon', ['idLecon' => $lecon->idLecon]);
        $this->assertDatabaseMissing('ressource', ['idRessource' => $ressource->idRessource]);
        Storage::disk('local')->assertMissing($path);
    }
}
