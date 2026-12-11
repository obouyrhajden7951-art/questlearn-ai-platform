<?php

namespace Tests\Feature\Rag;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Lecon;
use App\Models\Parcours;
use App\Models\Ressource;
use App\Models\Transcription;
use App\Models\Utilisateur;
use App\Services\Rag\RagCourseIndexingService;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RagCourseIndexingTest extends TestCase
{
    /** @var array<string, array{document_id: string, course_id: int, payload_hash: string}> */
    private array $remoteDocuments = [];

    /** @var list<array{method: string, document_id: string|null, payload: array}> */
    private array $requests = [];

    private ?int $rejectPutNumber = null;
    private int $putCount = 0;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.rag.base_url' => 'http://rag.internal:8010',
            'services.rag.token' => 'test-rag-secret',
            'services.rag.timeout' => 3,
        ]);
        $this->fakeRagService();
    }

    public function test_indexes_course_chapter_and_lesson_with_real_schema_metadata_and_context(): void
    {
        $course = $this->createCourse(description: 'Bases du PHP');
        $chapter = Chapitre::create([
            'idCours' => $course->idCours,
            'titreChapitre' => 'Variables',
            'descriptionChapitre' => '<p>Une variable stocke une valeur.</p>',
            'ordreChapitre' => 1,
        ]);
        $lesson = Lecon::create([
            'idChapitre' => $chapter->idChapitre,
            'titreLecon' => 'Déclaration',
            'contenuLecon' => '<p>Déclarer avec &lt;?php</p><script>secret()</script><p>Attribuer une valeur.</p>',
            'ordreLecon' => 1,
        ]);

        $validPath = Parcours::create([
            'idCours' => $course->idCours,
            'nomParcours' => 'Parcours actif',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        $draftPath = Parcours::create([
            'idCours' => $course->idCours,
            'nomParcours' => 'Parcours brouillon',
            'statutParcours' => Parcours::STATUT_BROUILLON,
        ]);
        $validGroup = $this->createGroup($course, $validPath, Groupe::STATUT_ACTIF);
        $inactiveGroup = $this->createGroup($course, $validPath, Groupe::STATUT_INACTIF);
        $draftGroup = $this->createGroup($course, $draftPath, Groupe::STATUT_ACTIF);

        $beforeCounts = [
            Cours::count(), Chapitre::count(), Lecon::count(), Groupe::count(), Parcours::count(),
        ];
        $result = app(RagCourseIndexingService::class)->syncCourse((int) $course->idCours);
        $afterCounts = [
            Cours::count(), Chapitre::count(), Lecon::count(), Groupe::count(), Parcours::count(),
        ];

        $this->assertSame($beforeCounts, $afterCounts, 'Indexation doit rester en lecture seule sur MySQL.');
        $this->assertSame(3, $result['indexed']);
        $this->assertSame([], $result['errors']);
        $this->assertSame([
            "course:{$course->idCours}",
            "chapter:{$chapter->idChapitre}",
            "lesson:{$lesson->idLecon}",
        ], array_column($this->putRequests(), 'document_id'));

        foreach ($this->putRequests() as $request) {
            $metadata = $request['payload']['metadata'];
            $this->assertSame((int) $course->idCours, $metadata['course_id']);
            $this->assertSame([(int) $validGroup->idGroupe], $metadata['group_ids']);
            $this->assertNotContains((int) $inactiveGroup->idGroupe, $metadata['group_ids']);
            $this->assertNotContains((int) $draftGroup->idGroupe, $metadata['group_ids']);
            $this->assertSame('und', $metadata['language']);
            $this->assertSame('sha256:'.hash('sha256', $request['payload']['text']), $request['payload']['content_hash']);
        }

        $lessonPayload = $this->payloadFor("lesson:{$lesson->idLecon}");
        $this->assertStringContainsString('Cours : Cours 1', $lessonPayload['text']);
        $this->assertStringContainsString('Chapitre : Variables', $lessonPayload['text']);
        $this->assertStringContainsString('Leçon : Déclaration', $lessonPayload['text']);
        $this->assertStringContainsString('Déclarer avec <?php Attribuer une valeur.', $lessonPayload['text']);
        $this->assertStringNotContainsString('secret()', $lessonPayload['text']);
        $this->assertSame((int) $chapter->idChapitre, $lessonPayload['metadata']['chapter_id']);
        $this->assertSame((int) $lesson->idLecon, $lessonPayload['metadata']['lesson_id']);
    }

    public function test_second_sync_is_unchanged_and_only_changed_content_is_reindexed(): void
    {
        $course = $this->createCourse(description: 'Description du cours');
        $this->createAccessibleGroup($course);
        $chapter = Chapitre::create([
            'idCours' => $course->idCours,
            'titreChapitre' => 'Chapitre',
            'descriptionChapitre' => 'Description du chapitre',
            'ordreChapitre' => 1,
        ]);
        $lesson = Lecon::create([
            'idChapitre' => $chapter->idChapitre,
            'titreLecon' => 'Leçon',
            'contenuLecon' => 'Contenu initial',
            'ordreLecon' => 1,
        ]);

        $indexer = app(RagCourseIndexingService::class);
        $first = $indexer->syncCourse((int) $course->idCours);
        $this->requests = [];
        $second = $indexer->syncCourse((int) $course->idCours);

        $this->assertSame(3, $first['indexed']);
        $this->assertSame(3, $second['unchanged']);
        $this->assertSame(0, $second['indexed']);

        $oldHash = $this->payloadFor("lesson:{$lesson->idLecon}")['payload_hash'];
        $lesson->update(['contenuLecon' => 'Contenu modifié']);
        $this->requests = [];
        $third = $indexer->syncCourse((int) $course->idCours);

        $this->assertSame(2, $third['unchanged']);
        $this->assertSame(1, $third['indexed']);
        $this->assertNotSame($oldHash, $this->payloadFor("lesson:{$lesson->idLecon}")['payload_hash']);
        $this->assertCount(3, $this->remoteDocuments, 'Un upsert conserve un seul document logique par identifiant.');
    }

    public function test_deleted_lesson_is_removed_without_touching_another_course(): void
    {
        $course = $this->createCourse(description: 'Cours publié');
        $otherCourse = $this->createCourse(description: 'Autre cours');
        $this->remoteDocuments['lesson:900'] = [
            'document_id' => 'lesson:900', 'course_id' => (int) $course->idCours, 'payload_hash' => 'old',
        ];
        $this->remoteDocuments['lesson:901'] = [
            'document_id' => 'lesson:901', 'course_id' => (int) $otherCourse->idCours, 'payload_hash' => 'other',
        ];

        $result = app(RagCourseIndexingService::class)->syncCourse((int) $course->idCours);

        $this->assertSame(1, $result['deleted']);
        $this->assertArrayNotHasKey('lesson:900', $this->remoteDocuments);
        $this->assertArrayHasKey('lesson:901', $this->remoteDocuments);
        $this->assertFalse($this->requestSeen('DELETE', 'lesson:901'));
    }

    public function test_unpublished_course_is_not_indexed_and_its_own_documents_are_removed(): void
    {
        $course = $this->createCourse(description: 'Cours archivé', status: Cours::STATUT_ARCHIVE);
        $this->remoteDocuments["course:{$course->idCours}"] = [
            'document_id' => "course:{$course->idCours}", 'course_id' => (int) $course->idCours, 'payload_hash' => 'old',
        ];

        $result = app(RagCourseIndexingService::class)->syncCourse((int) $course->idCours);

        $this->assertSame(1, $result['ignored']);
        $this->assertSame(1, $result['deleted']);
        $this->assertSame([], $this->putRequests());
        $this->assertArrayNotHasKey("course:{$course->idCours}", $this->remoteDocuments);
    }

    public function test_published_course_without_an_accessible_group_is_not_indexed(): void
    {
        $course = $this->createCourse(description: 'Sans groupe accessible');
        $this->remoteDocuments["course:{$course->idCours}"] = [
            'document_id' => "course:{$course->idCours}", 'course_id' => (int) $course->idCours, 'payload_hash' => 'old',
        ];

        $result = app(RagCourseIndexingService::class)->syncCourse((int) $course->idCours);

        $this->assertSame(1, $result['ignored']);
        $this->assertSame(1, $result['deleted']);
        $this->assertSame([], $this->putRequests());
        $this->assertArrayNotHasKey("course:{$course->idCours}", $this->remoteDocuments);
    }

    public function test_course_without_exploitable_content_is_reported_and_stale_docs_are_removed(): void
    {
        $course = $this->createCourse(description: '   ');
        $this->createAccessibleGroup($course);
        $this->remoteDocuments["course:{$course->idCours}"] = [
            'document_id' => "course:{$course->idCours}", 'course_id' => (int) $course->idCours, 'payload_hash' => 'old',
        ];

        $result = app(RagCourseIndexingService::class)->syncCourse((int) $course->idCours);

        $this->assertSame(1, count($result['errors']));
        $this->assertStringContainsString('aucun contenu pédagogique exploitable', $result['errors'][0]);
        $this->assertSame(1, $result['deleted']);
        $this->assertSame([], $this->putRequests());
    }

    public function test_one_rejected_document_does_not_stop_the_rest_of_the_course(): void
    {
        $course = $this->createCourse(description: 'Description du cours');
        $this->createAccessibleGroup($course);
        $chapter = Chapitre::create([
            'idCours' => $course->idCours,
            'titreChapitre' => 'Chapitre',
            'descriptionChapitre' => 'Description chapitre',
            'ordreChapitre' => 1,
        ]);
        Lecon::create([
            'idChapitre' => $chapter->idChapitre,
            'titreLecon' => 'Leçon',
            'contenuLecon' => 'Texte de leçon',
            'ordreLecon' => 1,
        ]);
        $this->rejectPutNumber = 2;

        $result = app(RagCourseIndexingService::class)->syncCourse((int) $course->idCours);

        $this->assertSame(2, $result['indexed']);
        $this->assertCount(1, $result['errors']);
        $this->assertSame(2, count($this->remoteDocuments));
    }

    public function test_artisan_command_can_target_one_course_and_does_not_write_mysql(): void
    {
        $course = $this->createCourse(description: 'Commandable');
        $this->createAccessibleGroup($course);
        $before = Cours::count();

        $this->artisan('questlearn:rag-index', ['--course' => $course->idCours])
            ->expectsOutputToContain('Cours examinés : 1')
            ->expectsOutputToContain('Documents indexés : 1')
            ->assertSuccessful();

        $this->assertSame($before, Cours::count());
        $this->assertCount(1, $this->putRequests());
    }

    public function test_extracts_and_indexes_pdf_and_txt_with_stable_metadata(): void
    {
        Storage::fake('local');
        $course = $this->createCourse(description: 'Description du cours');
        $group = $this->createAccessibleGroup($course);
        $chapter = Chapitre::create(['idCours' => $course->idCours, 'titreChapitre' => 'Docs', 'descriptionChapitre' => null, 'ordreChapitre' => 1]);
        $lesson = Lecon::create(['idChapitre' => $chapter->idChapitre, 'titreLecon' => 'Fichiers', 'contenuLecon' => 'Leçon de départ', 'ordreLecon' => 1]);
        $pdfPath = 'ressources_pedagogiques/hello.pdf';
        $txtPath = 'ressources_pedagogiques/hello.txt';
        Storage::disk('local')->put($pdfPath, $this->minimalPdf('Texte PDF indexable'));
        Storage::disk('local')->put($txtPath, "Texte TXT indexable\nDeuxième ligne.");
        $pdf = $this->createResource($lesson, 'PDF exploitable', 'PDF', $pdfPath);
        $txt = $this->createResource($lesson, 'TXT exploitable', 'AUTRE', $txtPath);

        $first = app(RagCourseIndexingService::class)->syncCourse((int) $course->idCours);
        $this->assertSame(2, $first['indexed_by_type']['RESSOURCE'] ?? 0);
        $pdfPayload = $this->payloadFor('resource:'.$pdf->idRessource);
        $txtPayload = $this->payloadFor('resource:'.$txt->idRessource);
        $this->assertStringContainsString('Texte PDF indexable', $pdfPayload['text']);
        $this->assertStringContainsString('Texte TXT indexable Deuxième ligne.', $txtPayload['text']);
        $this->assertSame((int) $group->idGroupe, $pdfPayload['metadata']['group_ids'][0]);
        $this->assertSame((int) $lesson->idLecon, $txtPayload['metadata']['lesson_id']);
        $this->assertSame('sha256:'.hash('sha256', $pdfPayload['text']), $pdfPayload['content_hash']);

        $this->requests = [];
        $second = app(RagCourseIndexingService::class)->syncCourse((int) $course->idCours);
        $this->assertSame(2, $second['unchanged_by_type']['RESSOURCE'] ?? 0);
        $this->assertCount(4, $this->remoteDocuments);
        Storage::disk('local')->put($txtPath, 'Texte TXT modifié.');
        $this->requests = [];
        $third = app(RagCourseIndexingService::class)->syncCourse((int) $course->idCours);
        $this->assertSame(1, $third['indexed_by_type']['RESSOURCE'] ?? 0);
        $this->assertSame(3, $third['unchanged']);
        $this->assertCount(4, $this->remoteDocuments, 'Le changement met à jour le même identifiant logique.');
    }

    public function test_skips_unreadable_and_unsupported_resources_and_removes_stale_resource_documents(): void
    {
        Storage::fake('local');
        $course = $this->createCourse(description: 'Description');
        $this->createAccessibleGroup($course);
        $chapter = Chapitre::create(['idCours' => $course->idCours, 'titreChapitre' => 'Docs', 'ordreChapitre' => 1]);
        $lesson = Lecon::create(['idChapitre' => $chapter->idChapitre, 'titreLecon' => 'Fichiers', 'contenuLecon' => 'Leçon', 'ordreLecon' => 1]);
        $missing = $this->createResource($lesson, 'Manquant', 'PDF', 'ressources_pedagogiques/missing.pdf');
        $unsupported = $this->createResource($lesson, 'Docx', 'AUTRE', 'ressources_pedagogiques/file.docx');
        Storage::disk('local')->put('ressources_pedagogiques/file.docx', 'not indexed');
        $this->remoteDocuments['resource:'.$missing->idRessource] = [
            'document_id' => 'resource:'.$missing->idRessource, 'course_id' => (int) $course->idCours, 'payload_hash' => 'stale',
        ];

        $result = app(RagCourseIndexingService::class)->syncCourse((int) $course->idCours);
        $this->assertSame(2, $result['ignored_by_type']['RESSOURCE'] ?? 0);
        $this->assertSame(1, $result['deleted_by_type']['RESSOURCE'] ?? 0);
        $this->assertArrayNotHasKey('resource:'.$missing->idRessource, $this->remoteDocuments);
        $this->assertGreaterThanOrEqual(2, count($result['ignored_items']));
        $this->assertStringContainsString('non pris en charge', implode(' ', $result['ignored_items']));
    }

    public function test_indexes_only_completed_nonempty_transcriptions_and_removes_them_when_ineligible(): void
    {
        Storage::fake('local');
        $course = $this->createCourse(description: 'Description');
        $this->createAccessibleGroup($course);
        $chapter = Chapitre::create(['idCours' => $course->idCours, 'titreChapitre' => 'Audio', 'ordreChapitre' => 1]);
        $lesson = Lecon::create(['idChapitre' => $chapter->idChapitre, 'titreLecon' => 'Vidéo', 'contenuLecon' => 'Leçon', 'ordreLecon' => 1]);
        $resource = $this->createResource($lesson, 'Vidéo', 'VIDEO', 'ressources_pedagogiques/video.mp4');
        $transcription = Transcription::create([
            'idRessource' => $resource->idRessource, 'texte' => 'Explication orale utile.', 'langue' => 'fr',
            'statutTranscription' => Transcription::STATUT_TERMINEE,
        ]);

        $indexed = app(RagCourseIndexingService::class)->syncCourse((int) $course->idCours);
        $payload = $this->payloadFor('transcription:'.$transcription->idTranscription);
        $this->assertSame('TRANSCRIPTION', $payload['metadata']['document_type']);
        $this->assertSame('fr', $payload['metadata']['language']);
        $this->assertSame((int) $resource->idRessource, $payload['metadata']['resource_id']);
        $this->assertSame(1, $indexed['indexed_by_type']['TRANSCRIPTION'] ?? 0);

        $transcription->update(['statutTranscription' => Transcription::STATUT_ECHEC]);
        $this->requests = [];
        $skipped = app(RagCourseIndexingService::class)->syncCourse((int) $course->idCours);
        $this->assertSame(1, $skipped['ignored_by_type']['TRANSCRIPTION'] ?? 0);
        $this->assertSame(1, $skipped['deleted_by_type']['TRANSCRIPTION'] ?? 0);
        $this->assertArrayNotHasKey('transcription:'.$transcription->idTranscription, $this->remoteDocuments);

        $transcription->update(['statutTranscription' => Transcription::STATUT_EN_COURS]);
        $pending = app(RagCourseIndexingService::class)->syncCourse((int) $course->idCours);
        $this->assertSame(1, $pending['ignored_by_type']['TRANSCRIPTION'] ?? 0);
        $this->assertStringContainsString('EN_COURS', implode(' ', $pending['ignored_items']));

        $transcription->update(['statutTranscription' => Transcription::STATUT_TERMINEE, 'texte' => '']);
        $empty = app(RagCourseIndexingService::class)->syncCourse((int) $course->idCours);
        $this->assertSame(1, $empty['ignored_by_type']['TRANSCRIPTION'] ?? 0);
    }

    private function fakeRagService(): void
    {
        Http::fake(function (ClientRequest $request) {
            return $this->fakeResponse($request);
        });
    }

    private function fakeResponse(ClientRequest $request)
    {
        $method = $request->method();
        $path = parse_url($request->url(), PHP_URL_PATH) ?: '';
        $documentId = rawurldecode((string) basename($path));
        $payload = $request->data();
        $this->requests[] = ['method' => $method, 'document_id' => null, 'payload' => $payload];

        if ($method === 'GET' && str_ends_with($path, '/v1/documents')) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $courseId = (int) ($query['course_id'] ?? 0);
            $records = array_values(array_filter(
                $this->remoteDocuments,
                static fn (array $document): bool => $document['course_id'] === $courseId,
            ));
            $offset = (int) ($query['offset'] ?? 0);
            $limit = (int) ($query['limit'] ?? 500);
            $page = array_slice($records, $offset, $limit);
            $hasMore = count($page) === $limit;

            return Http::response([
                'course_id' => $courseId,
                'documents' => array_map(static fn (array $row): array => [
                    'document_id' => $row['document_id'], 'course_id' => $row['course_id'],
                ], $page),
                'offset' => $offset,
                'next_offset' => $hasMore ? $offset + count($page) : null,
                'has_more' => $hasMore,
            ]);
        }

        if ($method === 'PUT') {
            $this->requests[array_key_last($this->requests)]['document_id'] = $documentId;
            $this->putCount++;
            if ($this->putCount === $this->rejectPutNumber) {
                return Http::response(['detail' => 'invalid'], 422);
            }

            $courseId = (int) data_get($payload, 'metadata.course_id');
            $payloadHash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
            $unchanged = ($this->remoteDocuments[$documentId]['payload_hash'] ?? null) === $payloadHash;
            $this->remoteDocuments[$documentId] = [
                'document_id' => $documentId,
                'course_id' => $courseId,
                'payload_hash' => $payloadHash,
            ];

            return Http::response([
                'document_id' => $documentId,
                'content_hash' => data_get($payload, 'content_hash'),
                'chunks_written' => 1,
                'status' => $unchanged ? 'unchanged' : 'indexed',
            ]);
        }

        if ($method === 'DELETE') {
            $this->requests[array_key_last($this->requests)]['document_id'] = $documentId;
            unset($this->remoteDocuments[$documentId]);
            return Http::response(['document_id' => $documentId, 'status' => 'deleted', 'chunks_deleted' => 1]);
        }

        return Http::response(['detail' => 'unexpected request'], 404);
    }

    private function createCourse(string $description, string $status = Cours::STATUT_PUBLIE): Cours
    {
        $admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'RAG',
            'email' => 'admin.rag.'.uniqid().'@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        return Cours::create([
            'idUtilisateurCreateur' => $admin->idUtilisateur,
            'titreCours' => 'Cours 1',
            'descriptionCours' => $description,
            'statutCours' => $status,
        ]);
    }

    private function createGroup(Cours $course, Parcours $path, string $status): Groupe
    {
        return Groupe::create([
            'idCours' => $course->idCours,
            'idParcours' => $path->idParcours,
            'nomGroupe' => 'Groupe '.uniqid(),
            'statutGroupe' => $status,
        ]);
    }

    private function createAccessibleGroup(Cours $course): Groupe
    {
        $path = Parcours::create([
            'idCours' => $course->idCours,
            'nomParcours' => 'Parcours actif',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);

        return $this->createGroup($course, $path, Groupe::STATUT_ACTIF);
    }

    private function createResource(Lecon $lesson, string $title, string $type, string $path): Ressource
    {
        return Ressource::create([
            'idLecon' => $lesson->idLecon, 'titreRessource' => $title, 'typeRessource' => $type,
            'cheminFichier' => $path, 'descriptionRessource' => 'Description facultative',
        ]);
    }

    private function minimalPdf(string $text): string
    {
        $stream = "BT /F1 12 Tf 72 720 Td (".$text.") Tj ET";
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

    /** @return list<array{method: string, document_id: string|null, payload: array}> */
    private function putRequests(): array
    {
        return array_values(array_filter($this->requests, static fn (array $request): bool => $request['method'] === 'PUT'));
    }

    private function payloadFor(string $documentId): array
    {
        foreach ($this->putRequests() as $request) {
            if ($request['document_id'] === $documentId) {
                return $request['payload'] + ['payload_hash' => hash('sha256', json_encode($request['payload'], JSON_THROW_ON_ERROR))];
            }
        }

        $this->fail("Aucun payload trouvé pour {$documentId}.");
    }

    private function requestSeen(string $method, string $documentId): bool
    {
        foreach ($this->requests as $request) {
            if ($request['method'] === $method && $request['document_id'] === $documentId) {
                return true;
            }
        }

        return false;
    }
}

