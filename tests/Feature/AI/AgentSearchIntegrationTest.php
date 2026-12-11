<?php

namespace Tests\Feature\AI;

use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\Utilisateur;
use App\Services\AI\Agent\AgentToolRegistry;
use App\Services\AI\AgentOrchestrator;
use App\Services\AI\CloudflareAIClient;
use App\Services\Rag\RagServiceClient;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

/**
 * Double du client Cloudflare pour l'intégration orchestrateur + recherche.
 */
class StubCloudflareForSearchClient extends CloudflareAIClient
{
    /** @var list<array<string, mixed>> */
    public array $queue = [];

    /** @var list<array<int, array<string, mixed>>> */
    public array $calls = [];

    public function __construct()
    {
    }

    public function chatWithTools(array $messages, array $tools, array $options = []): array
    {
        $this->calls[] = $messages;
        $next = array_shift($this->queue);

        if ($next instanceof \App\Services\AI\CloudflareAIException) {
            throw $next;
        }

        return $next;
    }
}

/**
 * Double du client RAG pour l'intégration orchestrateur + recherche.
 */
class StubRagForAgentClient extends RagServiceClient
{
    /** @var list<array<string, mixed>> */
    public array $calls = [];

    /** @var list<array<string, mixed>> */
    public array $sources = [];

    public function __construct()
    {
    }

    public function search(string $query, array $allowedCourseIds, array $allowedGroupIds, ?int $chapterId = null, ?int $maxSources = null, ?string $requestId = null): array
    {
        $this->calls[] = [
            'query' => $query,
            'courses' => $allowedCourseIds,
            'groups' => $allowedGroupIds,
            'chapter' => $chapterId,
        ];

        return [
            'sources' => $this->sources,
            'embedding_model' => 'bge-m3',
            'request_id' => 'req-agent',
        ];
    }
}

class AgentSearchIntegrationTest extends TestCase
{
    use CreatesPhase4Fixtures;

    private Utilisateur $admin;
    private Cours $cours;
    private Chapitre $chapitre;
    private StubRagForAgentClient $rag;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->phase4User(['role' => Utilisateur::ROLE_ADMIN, 'statutUtilisateur' => 1]);
        $this->cours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => Cours::STATUT_PUBLIE,
            'titreCours' => 'Cours recherche agent',
        ]);
        $this->chapitre = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 1]);
        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours recherche',
            'statutParcours' => 'ACTIF',
        ]);
        $groupe = Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe recherche',
            'statutGroupe' => 'ACTIF',
        ]);

        $this->rag = new StubRagForAgentClient;
        $this->rag->sources = [[
            'document_id' => 'lesson:7',
            'course_id' => $this->cours->idCours,
            'group_ids' => [$groupe->idGroupe],
            'chapter_id' => $this->chapitre->idChapitre,
            'lesson_id' => 7,
            'resource_id' => 9,
            'transcription_id' => null,
            'title' => 'Les variables',
            'document_type' => 'LECON',
            'chunk_id' => 'lesson:7:chunk:0:abc',
            'excerpt' => 'Une variable stocke une valeur nommée.',
            'score' => 0.81,
        ]];
        $this->app->instance(RagServiceClient::class, $this->rag);
    }

    private function response(?string $content, array $toolCalls = []): array
    {
        return [
            'content' => $content,
            'tool_calls' => $toolCalls,
            'finish_reason' => $toolCalls === [] ? 'stop' : 'tool_calls',
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5, 'total_tokens' => 15],
            'model' => '@cf/deepseek-ai/deepseek-v4.1-flash-1017',
        ];
    }

    private function orchestrator(StubCloudflareForSearchClient $client): AgentOrchestrator
    {
        return new AgentOrchestrator($client, AgentToolRegistry::withDefaultTools());
    }

    public function test_model_search_request_executes_tool_and_answers_from_passages(): void
    {
        $client = new StubCloudflareForSearchClient;
        $client->queue = [
            $this->response(null, [[
                'id' => 'call_search_1',
                'name' => 'search_course_content',
                'arguments' => [
                    'query' => 'les variables',
                    'cours_id' => $this->cours->idCours,
                ],
            ]]),
            $this->response('D\'après la leçon « Les variables », une variable stocke une valeur nommée.'),
        ];

        $result = $this->orchestrator($client)->run(
            $this->admin,
            'Que dit le cours sur les variables ?',
            [],
            $this->cours->idCours
        );

        $this->assertSame('completed', $result['status']);
        $this->assertSame('search_course_content', $result['tool_calls'][0]['name']);
        $this->assertSame('success', $result['tool_calls'][0]['status']);
        $this->assertCount(1, $this->rag->calls);
        $this->assertSame([$this->cours->idCours], $this->rag->calls[0]['courses']);

        $toolMessage = collect($client->calls[1])->firstWhere('role', 'tool');
        $this->assertSame('call_search_1', $toolMessage['tool_call_id']);
        $this->assertStringContainsString('Une variable stocke une valeur nommée.', $toolMessage['content']);
        $this->assertStringContainsString('Les variables', $toolMessage['content']);
    }

    public function test_cumulative_limit_still_applies_with_search_tool(): void
    {
        config(['services.agent_ai.max_tool_calls' => 1]);
        $searchCall = fn (string $id): array => [
            'id' => $id,
            'name' => 'search_course_content',
            'arguments' => ['query' => 'variables', 'cours_id' => $this->cours->idCours],
        ];
        $client = new StubCloudflareForSearchClient;
        $client->queue = [
            $this->response(null, [$searchCall('call_1')]),
            $this->response(null, [$searchCall('call_2')]),
            $this->response('Ne doit jamais être atteint.'),
        ];

        $result = $this->orchestrator($client)->run($this->admin, 'Cherche les variables', [], $this->cours->idCours);

        $this->assertSame('limit_reached', $result['status']);
        $this->assertSame('max_tool_calls', $result['limit']);
        $this->assertCount(1, $result['tool_calls']);
        $this->assertCount(1, $this->rag->calls);
    }

    public function test_default_registry_exposes_search_without_any_writing_tool(): void
    {
        $registry = AgentToolRegistry::withDefaultTools();

        $this->assertSame(
            ['get_course_structure', 'list_existing_challenges', 'search_course_content'],
            $registry->names()
        );
        $this->assertNull($registry->get('generate_defi_draft'));
        $this->assertNull($registry->get('publish_defi'));
        $this->assertNull($registry->get('validate_defi'));
        $this->assertNotNull($registry->get('search_course_content'));
    }
}
