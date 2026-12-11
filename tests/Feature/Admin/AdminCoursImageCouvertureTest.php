<?php

namespace Tests\Feature\Admin;

use App\Models\AppartenanceGroupe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\Utilisateur;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Phase 2 module gamifié — images de couverture des cours :
 * upload admin sur disque privé, validation MIME/taille, remplacement
 * avec suppression de l'ancien fichier, affichage authentifié avec
 * contrôle d'accès (admin libre, étudiant = cours publié de son groupe),
 * chemin physique jamais exposé.
 */
class AdminCoursImageCouvertureTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiantAutorise;
    private Utilisateur $etudiantAutre;
    private Cours $coursPublie;
    private Cours $coursBrouillon;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->useStoragePath(sys_get_temp_dir().DIRECTORY_SEPARATOR.'questlearn-ai-tests-'.getmypid());
        Storage::fake('local');

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin', 'prenomUtilisateur' => 'Cover',
            'email' => 'admin.cover@questlearn.ai', 'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN, 'statutUtilisateur' => 1,
        ]);
        $this->etudiantAutorise = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant', 'prenomUtilisateur' => 'Autorise',
            'email' => 'autorise.cover@questlearn.ai', 'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT, 'statutUtilisateur' => 1,
        ]);
        $this->etudiantAutre = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant', 'prenomUtilisateur' => 'Autre',
            'email' => 'autre.cover@questlearn.ai', 'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT, 'statutUtilisateur' => 1,
        ]);

        $this->coursPublie = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours publié couverture',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $this->coursBrouillon = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours brouillon couverture',
            'statutCours' => Cours::STATUT_BROUILLON,
        ]);

        $parcours = Parcours::create([
            'idCours' => $this->coursPublie->idCours, 'nomParcours' => 'Parcours couverture', 'statutParcours' => 'ACTIF',
        ]);
        $groupe = Groupe::create([
            'idCours' => $this->coursPublie->idCours, 'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe couverture', 'statutGroupe' => 'ACTIF',
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiantAutorise->idUtilisateur,
            'idGroupe' => $groupe->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);
    }

    private function pngFile(string $name = 'couverture.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jWlsAAAAASUVORK5CYII=', true);

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    private function upload(Utilisateur $user, Cours $cours, UploadedFile $file)
    {
        return $this->actingAs($user, 'sanctum')
            ->post("/api/admin/cours/{$cours->idCours}/image-couverture", ['image' => $file]);
    }

    public function test_admin_uploads_cover_stored_privately_without_exposing_path(): void
    {
        $response = $this->upload($this->admin, $this->coursPublie, $this->pngFile('../../couverture_evil.png'));

        $response->assertStatus(200)
            ->assertJsonPath('cours.imageCouvertureUrl', url("/api/cours/{$this->coursPublie->idCours}/image-couverture"))
            ->assertJsonMissingPath('cours.cheminImageCouverture');

        $stored = $this->coursPublie->fresh()->cheminImageCouverture;
        $this->assertNotEmpty($stored);
        $this->assertStringStartsWith('images_couverture/', $stored);
        $this->assertStringNotContainsString('evil', $stored);
        $this->assertStringNotContainsString('..', $stored);
        Storage::disk('local')->assertExists($stored);
    }

    public function test_replacement_deletes_old_file(): void
    {
        $this->upload($this->admin, $this->coursPublie, $this->pngFile('une.png'))->assertStatus(200);
        $first = $this->coursPublie->fresh()->cheminImageCouverture;

        $this->upload($this->admin, $this->coursPublie, $this->pngFile('deux.png'))->assertStatus(200);
        $second = $this->coursPublie->fresh()->cheminImageCouverture;

        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);
    }

    public function test_delete_removes_file_and_is_idempotent(): void
    {
        $this->upload($this->admin, $this->coursPublie, $this->pngFile())->assertStatus(200);
        $stored = $this->coursPublie->fresh()->cheminImageCouverture;

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/cours/{$this->coursPublie->idCours}/image-couverture")
            ->assertStatus(200)
            ->assertJsonPath('cours.imageCouvertureUrl', null);

        $this->assertNull($this->coursPublie->fresh()->cheminImageCouverture);
        Storage::disk('local')->assertMissing($stored);

        // Deuxième suppression : toujours 200, aucune erreur.
        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/cours/{$this->coursPublie->idCours}/image-couverture")
            ->assertStatus(200);
    }

    public function test_non_image_and_svg_are_rejected(): void
    {
        // MIME réel forcé (texte déguisé en .jpg) : en mode test, le faux
        // fichier devine sinon son MIME depuis l'extension.
        $this->upload($this->admin, $this->coursPublie,
            UploadedFile::fake()->createWithContent('couverture.jpg', 'ceci nest pas une image')->mimeType('text/plain'))
            ->assertStatus(422)->assertJsonValidationErrors('image');

        $svg = '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';
        $this->upload($this->admin, $this->coursPublie,
            UploadedFile::fake()->createWithContent('couverture.svg', $svg)->mimeType('image/svg+xml'))
            ->assertStatus(422)->assertJsonValidationErrors('image');

        $this->assertNull($this->coursPublie->fresh()->cheminImageCouverture);
    }

    public function test_oversized_image_is_rejected(): void
    {
        config(['pedagogie.images_couverture.max_file_size_kb' => 1]);

        $this->upload($this->admin, $this->coursPublie,
            UploadedFile::fake()->create('couverture.png', 6000, 'image/png'))
            ->assertStatus(422)->assertJsonValidationErrors('image');
    }

    public function test_upload_requires_admin_and_existing_course(): void
    {
        $this->upload($this->etudiantAutorise, $this->coursPublie, $this->pngFile())
            ->assertStatus(403);

        $this->upload($this->admin, $this->coursBrouillon, $this->pngFile())
            ->assertStatus(200);

        $this->actingAs($this->admin, 'sanctum')
            ->post('/api/admin/cours/999999/image-couverture', ['image' => $this->pngFile()])
            ->assertStatus(404);
    }

    public function test_admin_and_authorized_student_can_view_cover(): void
    {
        $this->upload($this->admin, $this->coursPublie, $this->pngFile())->assertStatus(200);
        $stored = $this->coursPublie->fresh()->cheminImageCouverture;

        foreach ([$this->admin, $this->etudiantAutorise] as $user) {
            $response = $this->actingAs($user, 'sanctum')
                ->get("/api/cours/{$this->coursPublie->idCours}/image-couverture");
            $response->assertStatus(200);
            $this->assertStringContainsString('image/png', $response->headers->get('Content-Type'));
            $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
            $this->assertStringNotContainsString($stored, $response->headers->get('Content-Disposition'));
        }
    }

    public function test_student_of_another_group_and_guest_cannot_view_cover(): void
    {
        $this->upload($this->admin, $this->coursPublie, $this->pngFile())->assertStatus(200);

        $this->actingAs($this->etudiantAutre, 'sanctum')
            ->get("/api/cours/{$this->coursPublie->idCours}/image-couverture")
            ->assertStatus(403);
    }

    public function test_guest_cannot_upload_or_view_cover(): void
    {
        $this->post("/api/admin/cours/{$this->coursPublie->idCours}/image-couverture")
            ->assertStatus(401);

        $this->get("/api/cours/{$this->coursPublie->idCours}/image-couverture")
            ->assertStatus(401);
    }

    public function test_no_cover_returns_404_and_resource_url_is_null(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->get("/api/cours/{$this->coursBrouillon->idCours}/image-couverture")
            ->assertStatus(404);

        $this->actingAs($this->etudiantAutorise, 'sanctum')
            ->getJson("/api/etudiant/cours/{$this->coursPublie->idCours}")
            ->assertStatus(200)
            ->assertJsonPath('cours.imageCouvertureUrl', null);
    }

    public function test_student_cannot_view_draft_course_cover(): void
    {
        $this->upload($this->admin, $this->coursBrouillon, $this->pngFile())->assertStatus(200);

        // L'admin voit la couverture du brouillon, l'étudiant non (cours non publié / hors groupe).
        $this->actingAs($this->admin, 'sanctum')
            ->get("/api/cours/{$this->coursBrouillon->idCours}/image-couverture")
            ->assertStatus(200);

        $this->actingAs($this->etudiantAutorise, 'sanctum')
            ->get("/api/cours/{$this->coursBrouillon->idCours}/image-couverture")
            ->assertStatus(403);
    }
}
