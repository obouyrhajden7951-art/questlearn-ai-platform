<?php

namespace Tests\Feature\Rag;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Lecon;
use App\Models\Parcours;
use App\Models\Utilisateur;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Indexation RAG automatique au fil de l'eau : un PDF ajouté par l'admin doit
 * être lu par le chatbot immédiatement (sans questlearn:rag-index manuel).
 * FastAPI est simulé via Http::fake (aucun appel réel).
 */
class RagAutoIndexingTest extends TestCase
{
    private Utilisateur $admin;
    private Cours $coursPublie;
    private Cours $coursBrouillon;
    private Groupe $groupe;
    private Lecon $lecon;
    private Lecon $leconBrouillon;

    /** @var list<array{method: string, url: string, data: array}> */
    private array $requests = [];
    private string $fakeMode = 'ok';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.rag.base_url' => 'http://127.0.0.1:8010',
            'services.rag.token' => 'test-token',
            'services.rag.timeout' => 5,
            'services.rag.auto_index' => true,
        ]);

        Http::fake(function (Request $request) {
            $this->requests[] = [
                'method' => $request->method(),
                'url' => $request->url(),
                'data' => $request->data(),
            ];

            if ($this->fakeMode === 'down') {
                return Http::response(['error' => 'service down'], 503);
            }

            $documentId = urldecode(basename((string) parse_url($request->url(), PHP_URL_PATH)));

            if ($request->method() === 'DELETE') {
                return Http::response([
                    'document_id' => $documentId,
                    'status' => 'deleted',
                    'chunks_deleted' => 2,
                ], 200);
            }

            return Http::response([
                'document_id' => $documentId,
                'content_hash' => 'sha256:deadbeef',
                'chunks_written' => 1,
                'status' => 'indexed',
            ], 200);
        });

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'RAG',
            'email' => 'admin.rag@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->coursPublie = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Volcans Auto',
            'descriptionCours' => 'Description du cours',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);

        $parcours = Parcours::create([
            'idCours' => $this->coursPublie->idCours,
            'nomParcours' => 'Parcours Auto',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);

        $this->groupe = Groupe::create([
            'idCours' => $this->coursPublie->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe Auto',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        $chapitre = Chapitre::create([
            'idCours' => $this->coursPublie->idCours,
            'titreChapitre' => 'Chapitre Auto',
            'ordreChapitre' => 1,
        ]);

        $this->lecon = Lecon::create([
            'idChapitre' => $chapitre->idChapitre,
            'titreLecon' => 'Leçon Auto',
            'contenuLecon' => 'Contenu initial de la leçon.',
            'ordreLecon' => 1,
        ]);

        $this->coursBrouillon = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Brouillon Auto',
            'statutCours' => Cours::STATUT_BROUILLON,
        ]);
        $chapitreBrouillon = Chapitre::create([
            'idCours' => $this->coursBrouillon->idCours,
            'titreChapitre' => 'Chapitre Brouillon',
            'ordreChapitre' => 1,
        ]);
        $this->leconBrouillon = Lecon::create([
            'idChapitre' => $chapitreBrouillon->idChapitre,
            'titreLecon' => 'Leçon Brouillon',
            'ordreLecon' => 1,
        ]);
    }

    /** @return array<int, array{method: string, url: string, data: array}> */
    private function requestsTo(string $documentId, string $method = 'PUT'): array
    {
        return array_values(array_filter(
            $this->requests,
            fn (array $request): bool => $request['method'] === $method
                && str_contains($request['url'], '/v1/documents/'.urlencode($documentId)),
        ));
    }

    private function uploadPdf(Lecon $lecon, string $text): int
    {
        $file = UploadedFile::fake()->createWithContent(
            'document-auto.pdf',
            $this->makePdf($text),
            'application/pdf',
        );

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/lecons/{$lecon->idLecon}/ressources", [
                'titreRessource' => 'Document Auto',
                'typeRessource' => 'PDF',
                'fichier' => $file,
            ]);

        $response->assertStatus(201);

        return (int) $response->json('ressource.idRessource');
    }

    public function test_uploading_pdf_indexes_it_immediately_for_the_chatbot(): void
    {
        $resourceId = $this->uploadPdf($this->lecon, 'La Terre compte trois couches principales : la croute, le manteau et le noyau.');

        $puts = $this->requestsTo("resource:{$resourceId}", 'PUT');
        $this->assertCount(1, $puts, 'Un PUT d’indexation doit partir vers FastAPI dès le téléversement.');

        $payload = $puts[0]['data'];
        $this->assertStringContainsString('trois couches principales', (string) ($payload['text'] ?? ''));
        $this->assertSame($this->coursPublie->idCours, $payload['metadata']['course_id'] ?? null);
        $this->assertSame($resourceId, $payload['metadata']['resource_id'] ?? null);
        $this->assertContains($this->groupe->idGroupe, $payload['metadata']['group_ids'] ?? []);
        $this->assertSame('RESSOURCE', $payload['metadata']['document_type'] ?? null);
    }

    public function test_updating_lesson_content_reindexes_the_lesson(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->putJson("/api/admin/lecons/{$this->lecon->idLecon}", [
                'contenuLecon' => 'Nouveau contenu pédagogique unique ABC123.',
            ])
            ->assertStatus(200);

        $puts = $this->requestsTo("lesson:{$this->lecon->idLecon}", 'PUT');
        $this->assertCount(1, $puts);
        $this->assertStringContainsString('ABC123', (string) ($puts[0]['data']['text'] ?? ''));
    }

    public function test_deleting_resource_removes_it_from_the_index(): void
    {
        $resourceId = $this->uploadPdf($this->lecon, 'Document à supprimer de l’index.');
        $this->requests = [];

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/ressources/{$resourceId}")
            ->assertStatus(200);

        $this->assertCount(1, $this->requestsTo("resource:{$resourceId}", 'DELETE'));
    }

    public function test_indexing_failure_does_not_break_the_upload(): void
    {
        $this->fakeMode = 'down';

        $resourceId = $this->uploadPdf($this->lecon, 'Document dont l’indexation échoue.');
        $this->assertGreaterThan(0, $resourceId);
    }

    public function test_resource_on_draft_course_is_not_indexed(): void
    {
        $this->uploadPdf($this->leconBrouillon, 'Document d’un cours brouillon.');

        $this->assertSame([], $this->requestsTo('resource', 'PUT'), 'Aucun document ne doit partir pour un cours non publié.');
    }

    private function makePdf(string $text): string
    {
        $stream = 'BT /F1 12 Tf 72 720 Td ('.$text.') Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
    }
}
