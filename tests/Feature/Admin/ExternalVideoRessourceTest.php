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

/**
 * Vidéos externes (YouTube/Vimeo) : validation de domaine, normalisation
 * en URL d'intégration, aucun fichier requis, téléchargement refusé.
 */
class ExternalVideoRessourceTest extends TestCase
{
    private Utilisateur $admin;
    private Lecon $lecon;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->useStoragePath(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'questlearn-ai-tests-' . getmypid());
        Storage::fake('local');

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin', 'prenomUtilisateur' => 'Video',
            'email' => 'admin.video@questlearn.ai', 'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN, 'statutUtilisateur' => 1,
        ]);
        $cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours vidéo externe',
        ]);
        $chapitre = Chapitre::create([
            'idCours' => $cours->idCours, 'titreChapitre' => 'Chapitre vidéo', 'ordreChapitre' => 1,
        ]);
        $this->lecon = Lecon::create([
            'idChapitre' => $chapitre->idChapitre,
            'titreLecon' => 'Leçon vidéo',
            'ordreLecon' => 1,
        ]);
    }

    private function storeUrl(string $url, string $type = 'VIDEO'): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/lecons/{$this->lecon->idLecon}/ressources", [
                'titreRessource' => 'Vidéo externe',
                'typeRessource' => $type,
                'descriptionRessource' => 'Vidéo hébergée externement',
                'urlExterne' => $url,
            ]);
    }

    public function test_youtube_watch_url_is_normalized_to_embed_without_file(): void
    {
        $this->storeUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=42')
            ->assertStatus(201)
            ->assertJsonPath('ressource.urlExterne', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ');

        $ressource = Ressource::first();
        $this->assertSame('', $ressource->cheminFichier);
        $this->assertFalse(Storage::disk('local')->exists('ressources_pedagogiques'));
    }

    public function test_youtu_be_and_vimeo_urls_are_normalized(): void
    {
        $this->storeUrl('https://youtu.be/dQw4w9WgXcQ?si=xyz')
            ->assertStatus(201)
            ->assertJsonPath('ressource.urlExterne', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ');

        $this->storeUrl('https://vimeo.com/123456789')
            ->assertStatus(201)
            ->assertJsonPath('ressource.urlExterne', 'https://player.vimeo.com/video/123456789');
    }

    public function test_unauthorized_domain_and_http_are_rejected(): void
    {
        $this->storeUrl('https://www.dailymotion.com/video/x123abc')
            ->assertStatus(422)
            ->assertJsonValidationErrors('urlExterne');

        $this->storeUrl('http://www.youtube.com/watch?v=dQw4w9WgXcQ')
            ->assertStatus(422)
            ->assertJsonValidationErrors('urlExterne');

        $this->assertDatabaseCount('ressource', 0);
    }

    public function test_external_url_is_refused_for_non_video_types(): void
    {
        $this->storeUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'PDF')
            ->assertStatus(422)
            ->assertJsonValidationErrors('urlExterne');
    }

    public function test_video_without_file_and_without_url_is_rejected(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/lecons/{$this->lecon->idLecon}/ressources", [
                'titreRessource' => 'Vidéo sans source',
                'typeRessource' => 'VIDEO',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('fichier');
    }

    public function test_file_and_url_together_are_rejected(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/lecons/{$this->lecon->idLecon}/ressources", [
                'titreRessource' => 'Double source',
                'typeRessource' => 'VIDEO',
                'urlExterne' => 'https://youtu.be/dQw4w9WgXcQ',
                'fichier' => UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4'),
            ])
            ->assertStatus(422);

        $this->assertDatabaseCount('ressource', 0);
    }

    public function test_external_video_cannot_be_downloaded(): void
    {
        $this->storeUrl('https://www.youtube.com/shorts/dQw4w9WgXcQ')->assertStatus(201);
        $ressource = Ressource::first();

        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/ressources/{$ressource->idRessource}/fichier")
            ->assertStatus(422);
    }

    public function test_update_file_resource_to_external_video(): void
    {
        $fileResource = Ressource::create([
            'idLecon' => $this->lecon->idLecon,
            'titreRessource' => 'Ancienne vidéo fichier',
            'typeRessource' => 'VIDEO',
            'cheminFichier' => 'ressources_pedagogiques/old.mp4',
        ]);
        Storage::disk('local')->put('ressources_pedagogiques/old.mp4', 'fake');

        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/ressources/{$fileResource->idRessource}", [
                'urlExterne' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
            ])
            ->assertOk()
            ->assertJsonPath('ressource.urlExterne', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ');

        $fileResource->refresh();
        $this->assertSame('', $fileResource->cheminFichier);
        Storage::disk('local')->assertMissing('ressources_pedagogiques/old.mp4');
    }

    public function test_student_cannot_create_external_video_resource(): void
    {
        $etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Etu', 'prenomUtilisateur' => 'Video',
            'email' => 'etu.video@questlearn.ai', 'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT, 'statutUtilisateur' => 1,
        ]);

        $this->actingAs($etudiant, 'sanctum')
            ->postJson("/api/admin/lecons/{$this->lecon->idLecon}/ressources", [
                'titreRessource' => 'Vidéo interdite',
                'typeRessource' => 'VIDEO',
                'urlExterne' => 'https://youtu.be/dQw4w9WgXcQ',
            ])
            ->assertStatus(403);
    }
}
