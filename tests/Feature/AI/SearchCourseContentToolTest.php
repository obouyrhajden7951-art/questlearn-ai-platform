<?php

namespace Tests\Feature\AI;

use App\Exceptions\RagServiceException;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\Utilisateur;
use App\Services\AI\Agent\AgentRunContext;
use App\Services\AI\Agent\AgentToolException;
use App\Services\AI\Agent\Tools\SearchCourseContentTool;
use App\Services\Rag\RagServiceClient;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

/**
 * Double du client RAG : aucune requête HTTP réelle.
 */
class FakeRagSearchClient extends RagServiceClient
{
    /** @var list<array{query: string, courses: array, groups: array, chapter: ?int, max: ?int}> */
    public array $calls = [];

    /** @var array{sources: list<array<string, mixed>>, embedding_model: string, request_id: string}|RagServiceException */
    public mixed $next = ['sources' => [], 'embedding_model' => 'bge-m3', 'request_id' => 'req'];

    public function __construct()
    {
        // Volontairement vide : pas de configuration réelle.
    }

    public function search(string $query, array $allowedCourseIds, array $allowedGroupIds, ?int $chapterId = null, ?int $maxSources = null, ?string $requestId = null): array
    {
        $this->calls[] = [
            'query' => $query,
            'courses' => $allowedCourseIds,
            'groups' => $allowedGroupIds,
            'chapter' => $chapterId,
            'max' => $maxSources,
        ];

        if ($this->next instanceof RagServiceException) {
            throw $this->next;
        }

        return $this->next;
    }
}

class SearchCourseContentToolTest extends TestCase
{
    use CreatesPhase4Fixtures;

    private Utilisateur $admin;
    private Cours $cours;
    private Chapitre $chapitre;
    private Groupe $groupe;
    private FakeRagSearchClient $rag;
    private SearchCourseContentTool $tool;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->phase4User(['role' => Utilisateur::ROLE_ADMIN, 'statutUtilisateur' => 1]);
        $this->cours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $this->chapitre = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 1]);
        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours agent',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        $this->groupe = Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe agent',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        $this->rag = new FakeRagSearchClient;
        $this->tool = new SearchCourseContentTool($this->rag);
    }

    private function context(?int $coursId = null): AgentRunContext
    {
        return AgentRunContext::create($this->admin, $coursId);
    }

    private function source(array $overrides = []): array
    {
        return array_merge([
            'document_id' => 'lesson:7',
            'course_id' => $this->cours->idCours,
            'group_ids' => [$this->groupe->idGroupe],
            'chapter_id' => $this->chapitre->idChapitre,
            'lesson_id' => 7,
            'resource_id' => 9,
            'transcription_id' => null,
            'title' => 'Les variables',
            'document_type' => 'LECON',
            'chunk_id' => 'lesson:7:chunk:0:abc',
            'excerpt' => 'Une variable stocke une valeur.',
            'score' => 0.8,
        ], $overrides);
    }

    private function stubSources(array $sources): void
    {
        $this->rag->next = [
            'sources' => $sources,
            'embedding_model' => 'bge-m3',
            'request_id' => 'req-tool',
        ];
    }

    public function test_normal_search_returns_whitelisted_sources(): void
    {
        $this->stubSources([$this->source(['cheminFichier' => '/var/lib/private.pdf'])]);

        $result = $this->tool->execute(
            ['query' => 'les variables', 'cours_id' => $this->cours->idCours],
            $this->context()
        );

        $this->assertSame($this->cours->idCours, $result['cours_id']);
        $this->assertCount(1, $result['sources']);
        $this->assertSame(
            ['document_id', 'title', 'document_type', 'chapter_id', 'lesson_id', 'resource_id', 'transcription_id', 'excerpt', 'score'],
            array_keys($result['sources'][0])
        );
        $this->assertStringNotContainsString('/var/lib', (string) json_encode($result));
    }

    public function test_search_is_limited_to_context_course_and_eligible_groups(): void
    {
        $this->stubSources([$this->source()]);

        $this->tool->execute(['query' => 'variables'], $this->context($this->cours->idCours));

        $this->assertSame([$this->cours->idCours], $this->rag->calls[0]['courses']);
        $this->assertSame([$this->groupe->idGroupe], $this->rag->calls[0]['groups']);
    }

    public function test_refuses_a_different_course_than_context(): void
    {
        try {
            $this->tool->execute(
                ['query' => 'variables', 'cours_id' => $this->cours->idCours + 100],
                $this->context($this->cours->idCours)
            );
            $this->fail('Une exception était attendue.');
        } catch (AgentToolException $e) {
            $this->assertSame(AgentToolException::CATEGORY_FORBIDDEN, $e->category);
        }

        $this->assertSame([], $this->rag->calls);
    }

    public function test_refuses_group_id_injection_from_model_arguments(): void
    {
        try {
            $this->tool->execute(
                ['query' => 'variables', 'cours_id' => $this->cours->idCours, 'group_id' => 999],
                $this->context()
            );
            $this->fail('Une exception était attendue.');
        } catch (AgentToolException $e) {
            $this->assertSame(AgentToolException::CATEGORY_INVALID_ARGUMENTS, $e->category);
        }

        $this->assertSame([], $this->rag->calls);
    }

    public function test_chapter_filter_is_enforced_and_post_validated(): void
    {
        $this->stubSources([$this->source(['chapter_id' => $this->chapitre->idChapitre + 50])]);

        try {
            $this->tool->execute(
                ['query' => 'variables', 'cours_id' => $this->cours->idCours, 'chapitre_id' => $this->chapitre->idChapitre],
                $this->context()
            );
            $this->fail('Une exception était attendue.');
        } catch (AgentToolException $e) {
            $this->assertSame(AgentToolException::CATEGORY_INTERNAL, $e->category);
        }

        $this->assertSame($this->chapitre->idChapitre, $this->rag->calls[0]['chapter']);
    }

    public function test_no_result_returns_empty_sources(): void
    {
        $this->stubSources([]);

        $result = $this->tool->execute(
            ['query' => 'introuvable', 'cours_id' => $this->cours->idCours],
            $this->context()
        );

        $this->assertSame([], $result['sources']);
    }

    public function test_fastapi_error_is_converted_to_generic_internal_error(): void
    {
        $this->rag->next = new RagServiceException('Échec FastAPI : HTTP 500 private-body');

        try {
            $this->tool->execute(
                ['query' => 'variables', 'cours_id' => $this->cours->idCours],
                $this->context()
            );
            $this->fail('Une exception était attendue.');
        } catch (AgentToolException $e) {
            $this->assertSame(AgentToolException::CATEGORY_INTERNAL, $e->category);
            $this->assertStringNotContainsString('private-body', $e->getMessage());
        }
    }

    public function test_unpublished_course_is_refused(): void
    {
        $draft = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => Cours::STATUT_BROUILLON,
        ]);

        try {
            $this->tool->execute(['query' => 'variables', 'cours_id' => $draft->idCours], $this->context());
            $this->fail('Une exception était attendue.');
        } catch (AgentToolException $e) {
            $this->assertSame(AgentToolException::CATEGORY_FORBIDDEN, $e->category);
        }

        $this->assertSame([], $this->rag->calls);
    }

    public function test_unknown_course_is_not_found(): void
    {
        try {
            $this->tool->execute(['query' => 'variables', 'cours_id' => 999999], $this->context());
            $this->fail('Une exception était attendue.');
        } catch (AgentToolException $e) {
            $this->assertSame(AgentToolException::CATEGORY_NOT_FOUND, $e->category);
        }

        $this->assertSame([], $this->rag->calls);
    }

    public function test_empty_query_is_invalid(): void
    {
        try {
            $this->tool->execute(['query' => '  ', 'cours_id' => $this->cours->idCours], $this->context());
            $this->fail('Une exception était attendue.');
        } catch (AgentToolException $e) {
            $this->assertSame(AgentToolException::CATEGORY_INVALID_ARGUMENTS, $e->category);
        }

        $this->assertSame([], $this->rag->calls);
    }
}
