<?php

namespace Tests\Feature\Admin;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Ressource;
use App\Models\Utilisateur;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Bucket Supabase Storage des PDF de cours : liste admin (métadonnées
 * uniquement) et copie d'une ressource locale vers le bucket.
 * Fournisseur simulé via Http::fake — la clé secrète reste serveur.
 */
class SupabaseStorageTest extends TestCase
{
    private Utilisateur $admin;

    private Utilisateur $etudiant;

    private Cours $cours;

    private Chapitre $chapitre;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.supabase.url' => 'https://test.supabase.co',
            'services.supabase.secret_key' => 'secret-test',
            'services.supabase.bucket' => 'cours-pdf',
        ]);

        Http::fake(function (Request $request) {
            $url = $request->url();

            if (str_contains($url, '/storage/v1/object/list/')) {
                $prefix = (string) ($request->data()['prefix'] ?? '');

                return Http::response($prefix === 'chapitre-1' ? [
                    ['name' => 'ressource-1.pdf', 'id' => 'obj-1', 'metadata' => ['size' => 123]],
                    ['name' => 'dossier', 'id' => null, 'metadata' => null],
                ] : [], 200);
            }

            if ($request->method() === 'PUT' && str_contains($url, '/storage/v1/object/')) {
                return Http::response(['Key' => 'cours-pdf/objet.pdf'], 200);
            }

            if (str_contains($url, '/storage/v1/bucket')) {
                return Http::response(['name' => 'cours-pdf'], 200);
            }

            return Http::response([], 404);
        });

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Supabase',
            'email' => 'admin.supabase@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);
        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant',
            'prenomUtilisateur' => 'Supabase',
            'email' => 'etudiant.supabase@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Supabase',
            'statutCours' => Cours::STATUT_BROUILLON,
        ]);
        $this->chapitre = Chapitre::create([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Chapitre 1',
            'ordreChapitre' => 1,
        ]);
    }

    public function test_admin_lists_bucket_objects_for_a_chapter_prefix(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/supabase/storage?prefix=chapitre-1');

        $response->assertStatus(200)
            ->assertJsonPath('bucket', 'cours-pdf')
            ->assertJsonCount(1, 'objects')
            ->assertJsonPath('objects.0.key', 'chapitre-1/ressource-1.pdf')
            ->assertJsonPath('objects.0.size', 123);

        // La clé secrète sert côté serveur uniquement (jamais renvoyée au client).
        $this->assertStringNotContainsString('secret-test', $response->getContent());
        Http::assertSent(fn (Request $request): bool => ($request->header('Authorization')[0] ?? '') === 'Bearer secret-test');
    }

    public function test_student_cannot_list_bucket_objects(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/admin/supabase/storage')
            ->assertStatus(403);

        Http::assertNothingSent();
    }

    public function test_admin_copies_chapter_pdf_to_supabase_bucket(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ressources_pedagogiques/chapitre.pdf', '%PDF-contenu-de-test');
        $ressource = Ressource::create([
            'idChapitre' => $this->chapitre->idChapitre,
            'titreRessource' => 'Chapitre 1 PDF',
            'typeRessource' => Ressource::TYPE_PDF,
            'cheminFichier' => 'ressources_pedagogiques/chapitre.pdf',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/supabase/storage/copy', ['ressourceId' => $ressource->idRessource]);

        $expectedKey = 'chapitre-'.$this->chapitre->idChapitre.'/ressource-'.$ressource->idRessource.'-chapitre-1-pdf.pdf';

        $response->assertStatus(201)
            ->assertJsonPath('bucket', 'cours-pdf')
            ->assertJsonPath('key', $expectedKey);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && str_contains($request->url(), '/storage/v1/object/cours-pdf/'.$expectedKey)
            && $request->body() === '%PDF-contenu-de-test');
    }

    public function test_missing_secret_returns_503(): void
    {
        config(['services.supabase.secret_key' => '']);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/supabase/storage')
            ->assertStatus(503)
            ->assertJsonPath('message', fn ($message): bool => str_contains((string) $message, 'pas configuré'));

        Http::assertNothingSent();
    }
}
