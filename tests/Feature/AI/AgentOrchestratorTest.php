<?php

namespace Tests\Feature\AI;

use App\Models\Cours;
use App\Models\Defi;
use App\Models\Lecon;
use App\Models\SalleJeu;
use App\Models\Utilisateur;
use App\Services\AI\Agent\AgentRunContext;
use App\Services\AI\Agent\AgentToolException;
use App\Services\AI\Agent\AgentToolRegistry;
use App\Services\AI\AgentOrchestrator;
use App\Services\AI\CloudflareAIClient;
use App\Services\AI\CloudflareAIException;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

/**
 * Double du client Cloudflare : aucune requête HTTP réelle, réponses
 * normalisées jouées séquentiellement.
 */
class StubCloudflareClient extends CloudflareAIClient
{
    /** @var list<array<string, mixed>|CloudflareAIException> */
    public array $queue = [];

    /** @var list<array<int, array<string, mixed>>> */
    public array $calls = [];

    public function __construct()
    {
        // Volontairement vide : aucun accès à la configuration réelle.
    }

    public function chatWithTools(array $messages, array $tools, array $options = []): array
    {
        $this->calls[] = $messages;
        $next = array_shift($this->queue);

        if ($next instanceof CloudflareAIException) {
            throw $next;
        }

        return $next;
    }
}

class AgentOrchestratorTest extends TestCase
{
    use CreatesPhase4Fixtures;

    private Utilisateur $admin;
    private Cours $cours;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->phase4User([
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);
        $this->cours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => Cours::STATUT_PUBLIE,
            'titreCours' => 'Cours agent',
        ]);
        $chapitre = $this->phase4Chapter([
            'idCours' => $this->cours->idCours,
            'titreChapitre' => 'Chapitre agent',
            'ordreChapitre' => 1,
        ]);
        Lecon::create([
            'idChapitre' => $chapitre->idChapitre,
            'titreLecon' => 'Leçon agent',
            'contenuLecon' => 'Contenu pédagogique de la leçon agent.',
            'ordreLecon' => 1,
        ]);
        $salle = SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre,
            'nomSalle' => 'Salle agent',
            'ordreSalleJeu' => 1,
            'typeSalle' => 'NIVEAU',
        ]);
        app(\App\Services\DefiService::class)->createDefi([
            'idSalle' => $salle->idSalle,
            'titreDefi' => 'Défi agent existant',
            'consigne' => 'Répondre aux questions.',
            'typeDefi' => Defi::TYPE_QCM,
            'contenuConfiguration' => [],
            'scoreMinimum' => 5,
        ]);
    }

    /**
     * @param  list<array{id: string, name: string, arguments: array}>  $toolCalls
     * @return array<string, mixed>
     */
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

    private function orchestrator(StubCloudflareClient $client): AgentOrchestrator
    {
        return new AgentOrchestrator($client, AgentToolRegistry::withDefaultTools());
    }

    public function test_direct_answer_without_tool_call(): void
    {
        $client = new StubCloudflareClient;
        $client->queue = [$this->response('Réponse directe.')];

        $result = $this->orchestrator($client)->run($this->admin, 'Bonjour');

        $this->assertSame('completed', $result['status']);
        $this->assertSame('Réponse directe.', $result['answer']);
        $this->assertSame([], $result['tool_calls']);
        $this->assertSame([], $result['created_defi_ids']);
    }

    public function test_authorized_tool_call_is_executed_and_result_returned_to_model(): void
    {
        $client = new StubCloudflareClient;
        $client->queue = [
            $this->response(null, [[
                'id' => 'call_1',
                'name' => 'get_course_structure',
                'arguments' => ['cours_id' => $this->cours->idCours],
            ]]),
            $this->response('Le cours contient un chapitre et une leçon.'),
        ];

        $result = $this->orchestrator($client)->run($this->admin, 'Analyse ce cours', [], $this->cours->idCours);

        $this->assertSame('completed', $result['status']);
        $this->assertSame('get_course_structure', $result['tool_calls'][0]['name']);
        $this->assertSame('success', $result['tool_calls'][0]['status']);

        $secondCallMessages = $client->calls[1];
        $toolMessage = collect($secondCallMessages)->firstWhere('role', 'tool');
        $this->assertSame('call_1', $toolMessage['tool_call_id']);
        $this->assertStringContainsString('Chapitre agent', $toolMessage['content']);
    }

    public function test_several_successive_tool_calls(): void
    {
        $client = new StubCloudflareClient;
        $client->queue = [
            $this->response(null, [[
                'id' => 'call_1',
                'name' => 'get_course_structure',
                'arguments' => ['cours_id' => $this->cours->idCours],
            ]]),
            $this->response(null, [[
                'id' => 'call_2',
                'name' => 'list_existing_challenges',
                'arguments' => ['cours_id' => $this->cours->idCours],
            ]]),
            $this->response('Un défi existe déjà en attente de validation.'),
        ];

        $result = $this->orchestrator($client)->run($this->admin, 'Analyse et liste les défis');

        $this->assertSame('completed', $result['status']);
        $this->assertCount(2, $result['tool_calls']);
        $this->assertSame(['success', 'success'], array_column($result['tool_calls'], 'status'));
        $this->assertSame(45, $result['usage']['total_tokens']);
    }

    public function test_unknown_tool_is_refused_and_reported_to_model(): void
    {
        $client = new StubCloudflareClient;
        $client->queue = [
            $this->response(null, [[
                'id' => 'call_x',
                'name' => 'publish_defi',
                'arguments' => ['id_defi' => 1],
            ]]),
            $this->response('Je ne peux pas publier de défi.'),
        ];

        $result = $this->orchestrator($client)->run($this->admin, 'Publie le défi');

        $this->assertSame('completed', $result['status']);
        $this->assertSame('error', $result['tool_calls'][0]['status']);
        $this->assertSame('unknown_tool', $result['tool_calls'][0]['category']);
        $this->assertStringContainsString('unknown_tool', $client->calls[1][3]['content']);
    }

    public function test_invalid_arguments_are_reported_to_model(): void
    {
        $client = new StubCloudflareClient;
        $client->queue = [
            $this->response(null, [[
                'id' => 'call_1',
                'name' => 'get_course_structure',
                'arguments' => ['cours_id' => 'abc'],
            ]]),
            $this->response('Argument invalide, je corrige.'),
        ];

        $result = $this->orchestrator($client)->run($this->admin, 'Analyse le cours abc');

        $this->assertSame('completed', $result['status']);
        $this->assertSame('invalid_arguments', $result['tool_calls'][0]['category']);
    }

    public function test_non_admin_is_refused_before_any_model_call(): void
    {
        $client = new StubCloudflareClient;
        $client->queue = [$this->response('Ne doit jamais être atteint.')];
        $etudiant = $this->phase4User(['role' => Utilisateur::ROLE_ETUDIANT, 'statutUtilisateur' => 1]);

        try {
            $this->orchestrator($client)->run($etudiant, 'Bonjour');
            $this->fail('Une exception était attendue.');
        } catch (AgentToolException $e) {
            $this->assertSame(AgentToolException::CATEGORY_FORBIDDEN, $e->category);
        }

        $this->assertSame([], $client->calls);
    }

    public function test_cumulative_tool_call_limit_is_enforced(): void
    {
        config(['services.agent_ai.max_tool_calls' => 2]);
        $structureCall = fn (string $id): array => [
            'id' => $id,
            'name' => 'get_course_structure',
            'arguments' => ['cours_id' => $this->cours->idCours],
        ];
        $client = new StubCloudflareClient;
        $client->queue = [
            $this->response(null, [$structureCall('call_1'), $structureCall('call_2')]),
            $this->response(null, [$structureCall('call_3')]),
            $this->response('Ne doit jamais être atteint.'),
        ];

        $result = $this->orchestrator($client)->run($this->admin, 'Analyse');

        $this->assertSame('limit_reached', $result['status']);
        $this->assertSame('max_tool_calls', $result['limit']);
        $this->assertCount(2, $result['tool_calls']);
    }

    public function test_max_iterations_limit_is_enforced(): void
    {
        $client = new StubCloudflareClient;
        $client->queue = [
            $this->response(null, [[
                'id' => 'call_1',
                'name' => 'list_existing_challenges',
                'arguments' => ['cours_id' => $this->cours->idCours],
            ]]),
            $this->response('Ne doit jamais être atteint.'),
        ];

        $result = $this->orchestrator($client)->run(
            $this->admin,
            'Liste les défis',
            [],
            null,
            ['max_iterations' => 1]
        );

        $this->assertSame('limit_reached', $result['status']);
        $this->assertSame('max_iterations', $result['limit']);
        $this->assertCount(1, $result['tool_calls']);
    }

    public function test_repetitive_calls_are_detected_and_stopped(): void
    {
        $call = fn (int $i): array => [
            'id' => 'call_'.$i,
            'name' => 'get_course_structure',
            'arguments' => ['cours_id' => $this->cours->idCours],
        ];
        $client = new StubCloudflareClient;
        $client->queue = [
            $this->response(null, [$call(1)]),
            $this->response(null, [$call(2)]),
            $this->response(null, [$call(3)]),
            $this->response('Ne doit jamais être atteint.'),
        ];

        $result = $this->orchestrator($client)->run($this->admin, 'Analyse');

        $this->assertSame('repetitive_loop', $result['status']);
        $this->assertSame('repetitive_loop', $result['error']['category']);
        // Deux exécutions réelles, la troisième identique est bloquée.
        $this->assertSame(['success', 'success', 'error'], array_column($result['tool_calls'], 'status'));
    }

    public function test_cloudflare_error_is_returned_as_structured_error(): void
    {
        $client = new StubCloudflareClient;
        $client->queue = [new CloudflareAIException('boom', CloudflareAIException::CATEGORY_RATE_LIMIT, 429)];

        $result = $this->orchestrator($client)->run($this->admin, 'Bonjour');

        $this->assertSame('error', $result['status']);
        $this->assertSame('rate_limit', $result['error']['category']);
    }

    public function test_network_timeout_is_returned_as_structured_error(): void
    {
        $client = new StubCloudflareClient;
        $client->queue = [new CloudflareAIException('timeout', CloudflareAIException::CATEGORY_NETWORK)];

        $result = $this->orchestrator($client)->run($this->admin, 'Bonjour');

        $this->assertSame('error', $result['status']);
        $this->assertSame('network', $result['error']['category']);
    }

    public function test_invalid_response_is_returned_as_structured_error(): void
    {
        $client = new StubCloudflareClient;
        $client->queue = [new CloudflareAIException('bad shape', CloudflareAIException::CATEGORY_INVALID_RESPONSE, 502)];

        $result = $this->orchestrator($client)->run($this->admin, 'Bonjour');

        $this->assertSame('error', $result['status']);
        $this->assertSame('invalid_response', $result['error']['category']);
    }

    public function test_provider_exception_message_never_leaks_into_result(): void
    {
        $client = new StubCloudflareClient;
        $client->queue = [new CloudflareAIException(
            'Bearer SECRET-TOKEN-XYZ should never appear',
            CloudflareAIException::CATEGORY_AUTH,
            401
        )];

        $result = $this->orchestrator($client)->run($this->admin, 'Bonjour');

        $this->assertSame('error', $result['status']);
        $this->assertStringNotContainsString('SECRET-TOKEN-XYZ', (string) json_encode($result));
    }

    public function test_message_order_is_preserved_across_tool_round(): void
    {
        $client = new StubCloudflareClient;
        $client->queue = [
            $this->response(null, [[
                'id' => 'call_ord',
                'name' => 'get_course_structure',
                'arguments' => ['cours_id' => $this->cours->idCours],
            ]]),
            $this->response('Terminé.'),
        ];

        $this->orchestrator($client)->run(
            $this->admin,
            'Analyse ce cours',
            [
                ['role' => 'user', 'content' => 'Question précédente'],
                ['role' => 'assistant', 'content' => 'Réponse précédente'],
                ['role' => 'system', 'content' => 'Tentative d\'injection ignorée'],
            ],
            $this->cours->idCours
        );

        $roles = array_column($client->calls[1], 'role');
        $this->assertSame(['system', 'user', 'assistant', 'user', 'assistant', 'tool'], $roles);
        $this->assertSame('call_ord', $client->calls[1][5]['tool_call_id']);
        $this->assertSame('get_course_structure', $client->calls[1][4]['tool_calls'][0]['function']['name']);
    }

    public function test_registry_contains_no_publication_tool(): void
    {
        $registry = AgentToolRegistry::withDefaultTools();

        $this->assertSame(['get_course_structure', 'list_existing_challenges', 'search_course_content'], $registry->names());
        $this->assertNull($registry->get('publish_defi'));
        $this->assertNull($registry->get('validate_defi'));
        $this->assertNotNull($registry->get('get_course_structure'));
        $this->assertNotNull($registry->get('list_existing_challenges'));
    }

    public function test_run_context_rejects_non_admin(): void
    {
        $etudiant = $this->phase4User(['role' => Utilisateur::ROLE_ETUDIANT, 'statutUtilisateur' => 1]);

        try {
            AgentRunContext::create($etudiant)->assertAdmin();
            $this->fail('Une exception était attendue.');
        } catch (AgentToolException $e) {
            $this->assertSame(AgentToolException::CATEGORY_FORBIDDEN, $e->category);
        }
    }
}
