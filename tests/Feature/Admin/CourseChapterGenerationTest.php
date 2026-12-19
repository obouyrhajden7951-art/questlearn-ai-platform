<?php

namespace Tests\Feature\Admin;

use App\Models\Cours;
use App\Models\Utilisateur;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Génération IA (Cloudflare) de chapitres + résumés depuis un PDF,
 * par tranches de 10 pages. Fournisseur simulé via Http::fake.
 */
class CourseChapterGenerationTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Cours $cours;

    /** @var list<array> */
    private array $requests = [];
    private string $fakeMode = 'ok';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.agent_ai.account_id' => 'acct-test',
            'services.agent_ai.api_token' => 'tok-test',
            'services.agent_ai.model' => '@cf/test-model',
            'services.agent_ai.base_url' => 'https://api.cloudflare.com/client/v4',
        ]);

        Http::fake(function (Request $request) {
            $this->requests[] = $request->data();

            if ($this->fakeMode === 'down') {
                return Http::response(['error' => 'service down'], 500);
            }

            $body = json_encode($request->data());
            $payload = str_contains((string) $body, 'Pages 11-12')
                ? ['titreChapitre' => 'Chapitre généré B', 'resume' => 'Résumé des pages 11 à 12 sur les éruptions volcaniques, leurs causes et leurs effets.']
                : ['titreChapitre' => 'Chapitre généré A', 'resume' => 'Résumé des pages 1 à 10 sur la structure de la Terre et ses trois couches principales.'];

            return Http::response([
                'choices' => [['message' => ['content' => json_encode($payload)], 'finish_reason' => 'stop']],
                'model' => '@cf/test-model',
            ], 200);
        });

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Chapitres',
            'email' => 'admin.chapitres@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant',
            'prenomUtilisateur' => 'Chapitres',
            'email' => 'etudiant.chapitres@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Volcans IA',
            'descriptionCours' => 'Cours de test génération IA',
            'statutCours' => Cours::STATUT_BROUILLON,
        ]);
    }

    private function uploadPdf(string $pdfBytes, string $filename = 'cours.pdf'): mixed
    {
        $file = UploadedFile::fake()->createWithContent($filename, $pdfBytes, 'application/pdf');

        return $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/cours/{$this->cours->idCours}/generate-chapters-from-pdf", [
                'fichier' => $file,
            ]);
    }

    public function test_generates_one_draft_chapter_per_ten_pages(): void
    {
        $pdf = $this->makePdf(12);

        $response = $this->uploadPdf($pdf);

        $response->assertStatus(200)
            ->assertJsonPath('totalPages', 12)
            ->assertJsonPath('source', 'cloudflare:@cf/test-model');

        $chapters = $response->json('chapters');
        $this->assertCount(2, $chapters);
        $this->assertSame('1-10', $chapters[0]['pages']);
        $this->assertSame('Chapitre généré A', $chapters[0]['titreChapitre']);
        $this->assertStringContainsString('structure de la Terre', $chapters[0]['descriptionChapitre']);
        $this->assertSame('11-12', $chapters[1]['pages']);
        $this->assertSame('Chapitre généré B', $chapters[1]['titreChapitre']);

        // Deux appels Cloudflare (un par tranche de 10 pages), aucun chapitre persisté.
        $this->assertCount(2, $this->requests);
        $this->assertDatabaseMissing('chapitre', ['titreChapitre' => 'Chapitre généré A']);
        $this->assertDatabaseMissing('chapitre', ['titreChapitre' => 'Chapitre généré B']);
    }

    public function test_non_pdf_upload_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('notes.txt', 'Du texte simple.', 'text/plain');

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/cours/{$this->cours->idCours}/generate-chapters-from-pdf", ['fichier' => $file])
            ->assertStatus(422);
    }

    public function test_cloudflare_failure_returns_502(): void
    {
        $this->fakeMode = 'down';

        $response = $this->uploadPdf($this->makePdf(3));

        $response->assertStatus(502)
            ->assertJsonPath('message', fn ($message): bool => str_contains((string) $message, 'Aucun chapitre'));
    }

    public function test_generation_without_configuration_returns_503(): void
    {
        config(['services.agent_ai.account_id' => '']);

        $response = $this->uploadPdf($this->makePdf(3));

        $response->assertStatus(503)
            ->assertJsonPath('message', fn ($message): bool => str_contains((string) $message, 'pas configurée'));
        $this->assertSame([], $this->requests);
    }

    public function test_student_cannot_generate_chapters(): void
    {
        $file = UploadedFile::fake()->createWithContent('cours.pdf', $this->makePdf(2), 'application/pdf');

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/admin/cours/{$this->cours->idCours}/generate-chapters-from-pdf", ['fichier' => $file])
            ->assertStatus(403);
    }

    /** Construit un PDF minimal de N pages, chacune avec une ligne de texte. */
    private function makePdf(int $pageCount): string
    {
        $fontId = 3;
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $pageIds = [];
        for ($i = 0; $i < $pageCount; $i++) {
            $pageIds[] = 4 + $i * 2;
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', array_map(static fn (int $id): string => "{$id} 0 R", $pageIds))."] /Count {$pageCount} >>";
        $objects[$fontId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

        for ($i = 0; $i < $pageCount; $i++) {
            $pageId = 4 + $i * 2;
            $contentId = $pageId + 1;
            $stream = 'BT /F1 12 Tf 72 720 Td (Page '.($i + 1).' : contenu sur les volcans et la structure de la Terre.) Tj ET';
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 {$fontId} 0 R >> >> /Contents {$contentId} 0 R >>";
            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream";
        }

        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$object}\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $size = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        for ($id = 1; $id < $size; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id] ?? 0);
        }

        return $pdf."trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
    }
}
