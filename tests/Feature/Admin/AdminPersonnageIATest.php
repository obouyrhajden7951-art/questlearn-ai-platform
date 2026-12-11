<?php

namespace Tests\Feature\Admin;

use App\Models\PersonnageIA;
use App\Models\ChoixPersonnage;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tests\Support\CreatesPhase4Fixtures;

class AdminPersonnageIATest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    protected Utilisateur $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->admin = $this->phase4User([
            'role' => 'ADMIN',
            'statutUtilisateur' => 1,
        ]);
    }

    public function test_admin_can_create_ai_character(): void
    {
        $image = $this->phase4PngUpload('character.png');
        $modele = UploadedFile::fake()->create('char.glb', 200);

        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/personnages-ia', [
            'nomPersonnageIA' => 'Aria la Sage',
            'typePersonnage' => 'FEMININ',
            'descriptionPersonnageIA' => 'Guide IA bienveillante pour les quêtes de logique.',
            'imagePersonnage' => $image,
            'modele3d' => $modele,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nomPersonnageIA', 'Aria la Sage')
            ->assertJsonPath('data.typePersonnage', 'FEMININ');

        $this->assertDatabaseHas('personnage_ia', [
            'nomPersonnageIA' => 'Aria la Sage',
            'typePersonnage' => 'FEMININ',
        ]);
    }

    public function test_ai_character_requires_valid_gender_type(): void
    {
        $image = $this->phase4PngUpload('character.png');

        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/personnages-ia', [
            'nomPersonnageIA' => 'Invalide Personnage',
            'typePersonnage' => 'ROBOT', // Doit être MASCULIN ou FEMININ
            'imagePersonnage' => $image,
        ]);

        $response->assertStatus(422);
    }

    public function test_admin_can_list_and_view_character_details(): void
    {
        $personnage = PersonnageIA::create([
            'nomPersonnageIA' => 'Personnage détail',
            'typePersonnage' => 'MASCULIN',
            'descriptionPersonnageIA' => 'Description de test.',
            'imagePersonnage' => 'personnages/images/detail.png',
        ]);

        $admin = $this->actingAs($this->admin, 'sanctum');
        $admin->getJson('/api/admin/personnages-ia')->assertStatus(200);
        $admin->getJson("/api/admin/personnages-ia/{$personnage->idPersonnage}")
            ->assertStatus(200)
            ->assertJsonPath('data.idPersonnage', $personnage->idPersonnage)
            ->assertJsonPath('data.choixEtudiantsCount', 0);
    }

    public function test_admin_can_replace_character_image_without_removing_it_before_save(): void
    {
        $oldPath = 'personnages/images/old.png';
        Storage::disk('public')->put($oldPath, 'old-image');
        $personnage = PersonnageIA::create([
            'nomPersonnageIA' => 'Personnage à modifier',
            'typePersonnage' => 'FEMININ',
            'descriptionPersonnageIA' => 'Description de test.',
            'imagePersonnage' => $oldPath,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/personnages-ia/{$personnage->idPersonnage}", [
                'nomPersonnageIA' => 'Personnage modifié',
                'imagePersonnage' => $this->phase4PngUpload('new.png'),
            ]);

        $response->assertStatus(200)->assertJsonPath('data.nomPersonnageIA', 'Personnage modifié');
        $personnage->refresh();
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($personnage->imagePersonnage);
    }

    public function test_admin_cannot_delete_a_chosen_character_or_its_image(): void
    {
        $path = 'personnages/images/chosen.png';
        Storage::disk('public')->put($path, 'image');
        $personnage = PersonnageIA::create([
            'nomPersonnageIA' => 'Personnage choisi',
            'typePersonnage' => 'MASCULIN',
            'descriptionPersonnageIA' => 'Description de test.',
            'imagePersonnage' => $path,
        ]);
        $etudiant = $this->phase4User(['role' => 'ETUDIANT']);
        ChoixPersonnage::create([
            'idUtilisateur' => $etudiant->idUtilisateur,
            'idPersonnage' => $personnage->idPersonnage,
            'dateChoix' => now(),
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/personnages-ia/{$personnage->idPersonnage}")
            ->assertStatus(422);

        $this->assertDatabaseHas('personnage_ia', ['idPersonnage' => $personnage->idPersonnage]);
        Storage::disk('public')->assertExists($path);
    }

    public function test_admin_can_delete_unused_character_and_its_assets(): void
    {
        $path = 'personnages/images/unused.png';
        Storage::disk('public')->put($path, 'image');
        $personnage = PersonnageIA::create([
            'nomPersonnageIA' => 'Personnage inutilisé',
            'typePersonnage' => 'FEMININ',
            'descriptionPersonnageIA' => 'Description de test.',
            'imagePersonnage' => $path,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/personnages-ia/{$personnage->idPersonnage}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('personnage_ia', ['idPersonnage' => $personnage->idPersonnage]);
        Storage::disk('public')->assertMissing($path);
    }
}
