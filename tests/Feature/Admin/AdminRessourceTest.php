<?php

namespace Tests\Feature\Admin;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Lecon;
use App\Models\Ressource;
use App\Models\Utilisateur;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminRessourceTest extends TestCase
{
    private Utilisateur $admin;
    private Lecon $lecon;

    protected function setUp(): void
    {
        parent::setUp();

        // Keep fake download files outside the workspace so PHP's readability
        // checks exercise the response instead of the workspace ACL sandbox.
        $this->app->useStoragePath(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'questlearn-ai-tests-' . getmypid());
        Storage::fake('local');

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Ressource',
            'email' => 'admin.ressource@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Ressources',
        ]);

        $chapitre = Chapitre::create([
            'idCours' => $cours->idCours,
            'titreChapitre' => 'Chapitre Ressources',
            'ordreChapitre' => 1,
        ]);

        $this->lecon = Lecon::create([
            'idChapitre' => $chapitre->idChapitre,
            'titreLecon' => 'Leçon Ressources',
            'ordreLecon' => 1,
        ]);
    }

    /**
     * 9. Ajout d'une ressource PDF (multipart/form-data).
     */
    public function test_admin_can_upload_pdf_resource(): void
    {
        $file = UploadedFile::fake()->create('cours_algo.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/lecons/{$this->lecon->idLecon}/ressources", [
                'titreRessource' => 'Support de cours PDF',
                'typeRessource' => 'PDF',
                'descriptionRessource' => 'Document complet en PDF',
                'fichier' => $file,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Ressource ajoutée avec succès',
                'ressource' => [
                    'titreRessource' => 'Support de cours PDF',
                    'typeRessource' => 'PDF',
                ],
            ]);

        $ressource = Ressource::first();
        $this->assertNotNull($ressource);
        $this->assertNotEmpty($ressource->cheminFichier);

        // Verify file stored on disk
        Storage::disk('local')->assertExists($ressource->cheminFichier);
    }

    /**
     * 10. Refus d'un fichier non autorisé (type MIME ou extension non conforme).
     */
    public function test_upload_fails_with_invalid_file_format_for_type(): void
    {
        // Declared as PDF but providing an executable or text file
        $file = UploadedFile::fake()->create('malicious.exe', 500, 'application/octet-stream');

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/lecons/{$this->lecon->idLecon}/ressources", [
                'titreRessource' => 'Faux PDF',
                'typeRessource' => 'PDF',
                'fichier' => $file,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['fichier']);
    }

    public function test_upload_fails_when_file_exceeds_configured_size_limit(): void
    {
        config(['pedagogie.ressources.max_file_size_kb' => 1]);
        $file = UploadedFile::fake()->create('large.pdf', 2, 'application/pdf');

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/lecons/{$this->lecon->idLecon}/ressources", [
                'titreRessource' => 'Fichier trop volumineux',
                'typeRessource' => 'PDF',
                'fichier' => $file,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['fichier']);
    }

    /**
     * Test admin can download resource file.
     */
    public function test_admin_can_download_resource_file(): void
    {
        $file = UploadedFile::fake()->create('document.pdf', 300, 'application/pdf');
        $path = $file->store('ressources_pedagogiques', 'local');

        $ressource = Ressource::create([
            'idLecon' => $this->lecon->idLecon,
            'titreRessource' => 'Document Test',
            'typeRessource' => 'PDF',
            'cheminFichier' => $path,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->get("/api/admin/ressources/{$ressource->idRessource}/fichier");

        $response->assertStatus(200)
            ->assertHeader('content-disposition');
    }

    /**
     * Test admin can delete resource and its physical file on disk is removed.
     */
    public function test_deleting_resource_removes_file_from_storage(): void
    {
        $file = UploadedFile::fake()->create('delete_me.pdf', 200, 'application/pdf');
        $path = $file->store('ressources_pedagogiques', 'local');

        $ressource = Ressource::create([
            'idLecon' => $this->lecon->idLecon,
            'titreRessource' => 'Fichier à supprimer',
            'typeRessource' => 'PDF',
            'cheminFichier' => $path,
        ]);

        Storage::disk('local')->assertExists($path);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/ressources/{$ressource->idRessource}");

        $response->assertStatus(200);

        // Verify DB record and physical file deleted
        $this->assertDatabaseMissing('ressource', ['idRessource' => $ressource->idRessource]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_deleting_resource_keeps_file_used_by_another_resource(): void
    {
        $file = UploadedFile::fake()->create('shared.pdf', 200, 'application/pdf');
        $path = $file->store('ressources_pedagogiques', 'local');

        $first = Ressource::create([
            'idLecon' => $this->lecon->idLecon,
            'titreRessource' => 'Première référence',
            'typeRessource' => 'PDF',
            'cheminFichier' => $path,
        ]);
        Ressource::create([
            'idLecon' => $this->lecon->idLecon,
            'titreRessource' => 'Deuxième référence',
            'typeRessource' => 'PDF',
            'cheminFichier' => $path,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/ressources/{$first->idRessource}")
            ->assertStatus(200);

        Storage::disk('local')->assertExists($path);
    }

    public function test_replacing_resource_file_preserves_shared_old_file(): void
    {
        $oldFile = UploadedFile::fake()->create('shared-old.pdf', 200, 'application/pdf');
        $oldPath = $oldFile->store('ressources_pedagogiques', 'local');
        $ressource = Ressource::create([
            'idLecon' => $this->lecon->idLecon,
            'titreRessource' => 'À remplacer',
            'typeRessource' => 'PDF',
            'cheminFichier' => $oldPath,
        ]);
        Ressource::create([
            'idLecon' => $this->lecon->idLecon,
            'titreRessource' => 'Référence conservée',
            'typeRessource' => 'PDF',
            'cheminFichier' => $oldPath,
        ]);

        $newFile = UploadedFile::fake()->create('replacement.pdf', 250, 'application/pdf');
        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/ressources/{$ressource->idRessource}", [
                'fichier' => $newFile,
            ]);

        $response->assertStatus(200);
        $ressource->refresh();
        $this->assertNotSame($oldPath, $ressource->cheminFichier);
        Storage::disk('local')->assertExists($oldPath);
        Storage::disk('local')->assertExists($ressource->cheminFichier);
    }

    public function test_analyzed_resource_cannot_be_deleted_and_its_file_is_preserved(): void
    {
        $file = UploadedFile::fake()->create('analyzed.pdf', 150, 'application/pdf');
        $path = $file->store('ressources_pedagogiques', 'local');
        $ressource = Ressource::create([
            'idLecon' => $this->lecon->idLecon,
            'titreRessource' => 'Ressource analysée',
            'typeRessource' => 'PDF',
            'cheminFichier' => $path,
        ]);
        DB::table('analyse_ia')->insert([
            'idUtilisateurDeclencheur' => $this->admin->idUtilisateur,
            'idRessource' => $ressource->idRessource,
            'statutAnalyseIA' => 'TERMINEE',
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/ressources/{$ressource->idRessource}")
            ->assertStatus(409);

        $this->assertDatabaseHas('ressource', ['idRessource' => $ressource->idRessource]);
        Storage::disk('local')->assertExists($path);
    }
}
