<?php

namespace Tests\Feature\Admin;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\ProgressionEtudiant;
use App\Models\SalleJeu;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tests\Support\CreatesPhase4Fixtures;

class AdminSalleTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    protected Utilisateur $admin;
    protected Cours $cours;
    protected Chapitre $chapitre;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->admin = $this->phase4User([
            'role' => 'ADMIN',
            'statutUtilisateur' => 1,
        ]);

        $this->cours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => 'PUBLIE',
        ]);

        $this->chapitre = $this->phase4Chapter([
            'idCours' => $this->cours->idCours,
            'ordreChapitre' => 1,
        ]);
    }

    public function test_create_salle_niveau_requires_id_chapitre(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/salles-jeu', [
            'nomSalle' => 'Salle Sans Chapitre',
            'ordreSalleJeu' => 1,
            'typeSalle' => 'NIVEAU',
            'idChapitre' => null,
        ]);

        $response->assertStatus(422);
    }

    public function test_create_salle_test_final_prohibits_id_chapitre(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/salles-jeu', [
            'nomSalle' => 'Grande Salle Finale',
            'ordreSalleJeu' => 10,
            'typeSalle' => 'TEST_FINAL',
            'idChapitre' => $this->chapitre->idChapitre,
        ]);

        $response->assertStatus(422);
    }

    public function test_create_salle_with_files_and_correct_chapter(): void
    {
        $image = $this->phase4PngUpload('room.png');
        $scene = UploadedFile::fake()->create('scene.gltf', 100);

        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/salles-jeu', [
            'nomSalle' => 'Salle des Algorithmes',
            'descriptionSalleJeu' => 'Une salle 3D médiévale.',
            'ordreSalleJeu' => 1,
            'typeSalle' => 'NIVEAU',
            'idChapitre' => $this->chapitre->idChapitre,
            'image3d' => $image,
            'scene3d' => $scene,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nomSalle', 'Salle des Algorithmes')
            ->assertJsonPath('data.typeSalle', 'NIVEAU');

        $salle = SalleJeu::first();
        $this->assertNotNull($salle->cheminImage3d);
        $this->assertNotNull($salle->cheminScene3d);
        Storage::disk('public')->assertExists($salle->cheminImage3d);
        Storage::disk('public')->assertExists($salle->cheminScene3d);
    }

    public function test_ordre_salle_must_be_greater_than_zero(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/salles-jeu', [
            'nomSalle' => 'Salle Invalide',
            'ordreSalleJeu' => 0,
            'typeSalle' => 'TEST_FINAL',
        ]);

        $response->assertStatus(422);
    }

    public function test_admin_can_list_view_update_and_delete_unused_room(): void
    {
        $path = 'salles/images/to-delete.png';
        Storage::disk('public')->put($path, 'image');
        $salle = SalleJeu::create([
            'idChapitre' => $this->chapitre->idChapitre,
            'nomSalle' => 'Salle temporaire',
            'ordreSalleJeu' => 1,
            'typeSalle' => 'NIVEAU',
            'cheminImage3d' => $path,
        ]);
        $admin = $this->actingAs($this->admin, 'sanctum');

        $admin->getJson('/api/admin/salles-jeu')->assertStatus(200);
        $admin->getJson("/api/admin/salles-jeu/{$salle->idSalle}")
            ->assertStatus(200)
            ->assertJsonPath('data.idSalle', $salle->idSalle);
        $admin->putJson("/api/admin/salles-jeu/{$salle->idSalle}", [
            'nomSalle' => 'Salle mise à jour',
        ])->assertStatus(200)->assertJsonPath('data.nomSalle', 'Salle mise à jour');
        $admin->deleteJson("/api/admin/salles-jeu/{$salle->idSalle}")->assertStatus(200);

        $this->assertDatabaseMissing('salle_jeu', ['idSalle' => $salle->idSalle]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_room_with_student_progression_cannot_be_deleted_or_lose_its_assets(): void
    {
        $path = 'salles/images/in-use.png';
        Storage::disk('public')->put($path, 'image');
        $salle = SalleJeu::create([
            'idChapitre' => $this->chapitre->idChapitre,
            'nomSalle' => 'Salle utilisée',
            'ordreSalleJeu' => 1,
            'typeSalle' => 'NIVEAU',
            'cheminImage3d' => $path,
        ]);
        $etudiant = $this->phase4User(['role' => 'ETUDIANT']);
        ProgressionEtudiant::create([
            'idUtilisateur' => $etudiant->idUtilisateur,
            'idSalle' => $salle->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_VERROUILLEE,
            'sourceDeblocage' => ProgressionEtudiant::SOURCE_AUTOMATIQUE,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/salles-jeu/{$salle->idSalle}")
            ->assertStatus(422);

        $this->assertDatabaseHas('salle_jeu', ['idSalle' => $salle->idSalle]);
        Storage::disk('public')->assertExists($path);
    }
}
