<?php

namespace Tests\Feature\AI;

use App\Services\AI\CloudflareAIClient;
use App\Services\AI\CloudflareAIException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Tests 100 % simulés du client Cloudflare : Http::fake + preventStrayRequests,
 * aucun appel réel, aucun crédit consommé.
 */
class CloudflareAIClientTest extends TestCase
{
    private const TOKEN = 'test-cloudflare-token';
    private const ACCOUNT = 'test-account-id';
    private const MODEL = '@cf/deepseek-ai/deepseek-v4.1-flash-1017';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'services.agent_ai.provider' => 'cloudflare',
            'services.agent_ai.account_id' => self::ACCOUNT,
            'services.agent_ai.api_token' => self::TOKEN,
            'services.agent_ai.model' => self::MODEL,
            'services.agent_ai.base_url' => 'https://api.cloudflare.com/client/v4',
            'services.agent_ai.timeout' => 7,
            'services.agent_ai.max_tool_calls' => 2,
            'services.agent_ai.reasoning_effort' => 'low',
        ]);
    }

    private function client(array $overrides = []): CloudflareAIClient
    {
        return new CloudflareAIClient($overrides !== [] ? array_merge([
            'account_id' => self::ACCOUNT,
            'api_token' => self::TOKEN,
            'model' => self::MODEL,
            'base_url' => 'https://api.cloudflare.com/client/v4',
            'timeout' => 7,
            'max_tool_calls' => 2,
            'reasoning_effort' => 'low',
        ], $overrides) : null);
    }

    /**
     * @param  array<string, mixed>  $message
     * @return array<string, mixed>
     */
    private function completionPayload(array $message, ?string $finishReason = 'stop'): array
    {
        return [
            'id' => 'chatcmpl-test',
            'object' => 'chat.completion',
            'model' => self::MODEL,
            'choices' => [[
                'index' => 0,
                'message' => array_merge(['role' => 'assistant', 'content' => null], $message),
                'finish_reason' => $finishReason,
            ]],
            'usage' => ['prompt_tokens' => 12, 'completion_tokens' => 5, 'total_tokens' => 17],
        ];
    }

    private function tools(): array
    {
        return [[
            'type' => 'function',
            'function' => [
                'name' => 'get_course_structure',
                'description' => 'Lire la structure d\'un cours.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => ['cours_id' => ['type' => 'integer']],
                    'required' => ['cours_id'],
                    'additionalProperties' => false,
                ],
            ],
        ]];
    }

    public function test_normal_response_is_parsed(): void
    {
        Http::fake(['*' => Http::response($this->completionPayload(['content' => 'Bonjour !']))]);

        $result = $this->client()->chat([['role' => 'user', 'content' => 'Bonjour']]);

        $this->assertSame('Bonjour !', $result['content']);
        $this->assertSame([], $result['tool_calls']);
        $this->assertSame('stop', $result['finish_reason']);
        $this->assertSame(17, $result['usage']['total_tokens']);
    }

    public function test_configured_model_is_sent(): void
    {
        Http::fake(['*' => Http::response($this->completionPayload(['content' => 'OK']))]);

        $this->client()->chat([['role' => 'user', 'content' => 'Test']]);

        Http::assertSent(fn (ClientRequest $r): bool => $r->data()['model'] === self::MODEL);
    }

    public function test_bearer_authentication_and_url_are_correct(): void
    {
        Http::fake(['*' => Http::response($this->completionPayload(['content' => 'OK']))]);

        $this->client()->chat([['role' => 'user', 'content' => 'Test']]);

        Http::assertSent(fn (ClientRequest $r): bool => $r->url() === 'https://api.cloudflare.com/client/v4/accounts/'
            . self::ACCOUNT . '/ai/v1/chat/completions'
            && $r->hasHeader('Authorization', 'Bearer ' . self::TOKEN));
    }

    public function test_tools_are_sent_with_parallel_calls_disabled(): void
    {
        Http::fake(['*' => Http::response($this->completionPayload(['content' => null]))]);

        $this->client()->chatWithTools(
            [['role' => 'user', 'content' => 'Analyse le cours']],
            $this->tools()
        );

        Http::assertSent(function (ClientRequest $r): bool {
            $data = $r->data();

            return ($data['parallel_tool_calls'] ?? null) === false
                && ($data['tool_choice'] ?? null) === 'auto'
                && ($data['tools'][0]['function']['name'] ?? null) === 'get_course_structure'
                && ($data['reasoning_effort'] ?? null) === 'low';
        });
    }

    public function test_valid_tool_calls_are_parsed(): void
    {
        Http::fake(['*' => Http::response($this->completionPayload([
            'content' => null,
            'tool_calls' => [[
                'id' => 'call_abc',
                'type' => 'function',
                'function' => ['name' => 'get_course_structure', 'arguments' => '{"cours_id": 42}'],
            ]],
        ], 'tool_calls'))]);

        $result = $this->client()->chatWithTools(
            [['role' => 'user', 'content' => 'Analyse le cours 42']],
            $this->tools()
        );

        $this->assertSame([[
            'id' => 'call_abc',
            'name' => 'get_course_structure',
            'arguments' => ['cours_id' => 42],
        ]], $result['tool_calls']);
        $this->assertSame('tool_calls', $result['finish_reason']);
    }

    public function test_native_envelope_result_choices_is_unwrapped(): void
    {
        Http::fake(['*' => Http::response([
            'success' => true,
            'result' => $this->completionPayload(['content' => 'Enveloppe native']),
            'errors' => [],
            'messages' => [],
        ])]);

        $result = $this->client()->chat([['role' => 'user', 'content' => 'Bonjour']]);

        $this->assertSame('Enveloppe native', $result['content']);
    }

    public function test_connection_timeout_is_a_network_error(): void
    {
        Http::fake(function (): never {
            throw new ConnectionException('cURL error 28: timed out');
        });

        try {
            $this->client()->chat([['role' => 'user', 'content' => 'Test']]);
            $this->fail('Une exception était attendue.');
        } catch (CloudflareAIException $e) {
            $this->assertSame(CloudflareAIException::CATEGORY_NETWORK, $e->category);
            $this->assertStringNotContainsString(self::TOKEN, $e->getMessage());
        }
    }

    public function test_http_401_is_an_auth_error(): void
    {
        Http::fake(['*' => Http::response(['error' => 'private-body'], 401)]);

        try {
            $this->client()->chat([['role' => 'user', 'content' => 'Test']]);
            $this->fail('Une exception était attendue.');
        } catch (CloudflareAIException $e) {
            $this->assertSame(CloudflareAIException::CATEGORY_AUTH, $e->category);
            $this->assertSame(401, $e->status);
            $this->assertStringNotContainsString('private-body', $e->getMessage());
            $this->assertStringNotContainsString(self::TOKEN, $e->getMessage());
        }
    }

    public function test_http_403_is_an_auth_error(): void
    {
        Http::fake(['*' => Http::response(['error' => 'private-body'], 403)]);

        try {
            $this->client()->chat([['role' => 'user', 'content' => 'Test']]);
            $this->fail('Une exception était attendue.');
        } catch (CloudflareAIException $e) {
            $this->assertSame(CloudflareAIException::CATEGORY_AUTH, $e->category);
            $this->assertSame(403, $e->status);
        }
    }

    public function test_http_429_is_a_rate_limit_error(): void
    {
        Http::fake(['*' => Http::response(['error' => 'slow down'], 429)]);

        try {
            $this->client()->chat([['role' => 'user', 'content' => 'Test']]);
            $this->fail('Une exception était attendue.');
        } catch (CloudflareAIException $e) {
            $this->assertSame(CloudflareAIException::CATEGORY_RATE_LIMIT, $e->category);
            $this->assertSame(429, $e->status);
        }
    }

    public function test_http_500_is_a_provider_unavailable_error(): void
    {
        Http::fake(['*' => Http::response(['error' => 'boom'], 500)]);

        try {
            $this->client()->chat([['role' => 'user', 'content' => 'Test']]);
            $this->fail('Une exception était attendue.');
        } catch (CloudflareAIException $e) {
            $this->assertSame(CloudflareAIException::CATEGORY_PROVIDER_UNAVAILABLE, $e->category);
            $this->assertSame(500, $e->status);
            $this->assertStringNotContainsString('boom', $e->getMessage());
        }
    }

    public function test_malformed_json_response_is_rejected(): void
    {
        Http::fake(['*' => Http::response('not-json', 200, ['Content-Type' => 'application/json'])]);

        try {
            $this->client()->chat([['role' => 'user', 'content' => 'Test']]);
            $this->fail('Une exception était attendue.');
        } catch (CloudflareAIException $e) {
            $this->assertSame(CloudflareAIException::CATEGORY_INVALID_RESPONSE, $e->category);
        }
    }

    public function test_missing_account_id_is_rejected_before_any_http_call(): void
    {
        Http::fake();

        try {
            $this->client(['account_id' => ''])->chat([['role' => 'user', 'content' => 'Test']]);
            $this->fail('Une exception était attendue.');
        } catch (CloudflareAIException $e) {
            $this->assertSame(CloudflareAIException::CATEGORY_CONFIG_MISSING, $e->category);
        }

        Http::assertNothingSent();
    }

    public function test_missing_token_is_rejected_before_any_http_call(): void
    {
        Http::fake();

        try {
            $this->client(['api_token' => ''])->chat([['role' => 'user', 'content' => 'Test']]);
            $this->fail('Une exception était attendue.');
        } catch (CloudflareAIException $e) {
            $this->assertSame(CloudflareAIException::CATEGORY_CONFIG_MISSING, $e->category);
        }

        Http::assertNothingSent();
    }

    public function test_tool_call_limit_is_enforced(): void
    {
        $toolCall = fn (int $i): array => [
            'id' => 'call_'.$i,
            'type' => 'function',
            'function' => ['name' => 'get_course_structure', 'arguments' => '{"cours_id": 1}'],
        ];
        Http::fake(['*' => Http::response($this->completionPayload([
            'content' => null,
            'tool_calls' => [$toolCall(1), $toolCall(2), $toolCall(3)],
        ], 'tool_calls'))]);

        try {
            $this->client()->chatWithTools([['role' => 'user', 'content' => 'Test']], $this->tools());
            $this->fail('Une exception était attendue.');
        } catch (CloudflareAIException $e) {
            $this->assertSame(CloudflareAIException::CATEGORY_TOOL_LIMIT_EXCEEDED, $e->category);
        }
    }

    public function test_unknown_tool_is_rejected(): void
    {
        Http::fake(['*' => Http::response($this->completionPayload([
            'content' => null,
            'tool_calls' => [[
                'id' => 'call_x',
                'type' => 'function',
                'function' => ['name' => 'publish_defi', 'arguments' => '{}'],
            ]],
        ], 'tool_calls'))]);

        try {
            $this->client()->chatWithTools([['role' => 'user', 'content' => 'Test']], $this->tools());
            $this->fail('Une exception était attendue.');
        } catch (CloudflareAIException $e) {
            $this->assertSame(CloudflareAIException::CATEGORY_UNKNOWN_TOOL, $e->category);
        }
    }

    public function test_invalid_tool_arguments_are_rejected(): void
    {
        Http::fake(['*' => Http::response($this->completionPayload([
            'content' => null,
            'tool_calls' => [[
                'id' => 'call_x',
                'type' => 'function',
                'function' => ['name' => 'get_course_structure', 'arguments' => 'not-json{'],
            ]],
        ], 'tool_calls'))]);

        try {
            $this->client()->chatWithTools([['role' => 'user', 'content' => 'Test']], $this->tools());
            $this->fail('Une exception était attendue.');
        } catch (CloudflareAIException $e) {
            $this->assertSame(CloudflareAIException::CATEGORY_INVALID_TOOL_ARGUMENTS, $e->category);
        }
    }

    public function test_token_is_never_logged_or_exposed_on_error(): void
    {
        Http::fake(['*' => Http::response(['error' => 'private-body'], 500)]);
        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function (string $message, array $context = []): bool {
                $logEntry = json_encode([$message, $context]);

                return ! str_contains((string) $logEntry, self::TOKEN)
                    && ! str_contains((string) $logEntry, 'private-body');
            });

        try {
            $this->client()->chat([['role' => 'user', 'content' => 'Test']]);
            $this->fail('Une exception était attendue.');
        } catch (CloudflareAIException $e) {
            $this->assertStringNotContainsString(self::TOKEN, $e->getMessage());
            $this->assertStringNotContainsString('private-body', $e->getMessage());
        }
    }
}
