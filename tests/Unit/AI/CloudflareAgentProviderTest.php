<?php

namespace Tests\Unit\AI;

use App\Services\AI\AIProviderService;
use App\Services\AI\CloudflareAIException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;

final class CloudflareAgentProviderTest extends TestCase
{
    private const ACCOUNT = 'test-account-id';
    private const TOKEN = 'test-cloudflare-agent-token';
    private const MODEL = '@cf/deepseek-ai/deepseek-v4.1-flash-1017';
    private const URL = 'https://api.cloudflare.com/client/v4/accounts/test-account-id/ai/v1/chat/completions';

    public function createApplication()
    {
        $app = require dirname(__DIR__, 3).'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Log::spy();
        $this->configureAgent();
    }

    public function test_missing_configuration_fails_without_sending_a_request(): void
    {
        config(['services.agent_ai.account_id' => '', 'services.agent_ai.api_token' => '']);
        Http::fake();

        $this->assertAgentException(
            fn () => $this->provider()->chatWithTools($this->messages(), $this->tools()),
            CloudflareAIException::CATEGORY_CONFIG_MISSING,
        );

        Http::assertNothingSent();
    }

    public function test_valid_response_without_tool_calls_is_normalized(): void
    {
        Http::fake(['*' => Http::response($this->completion(['content' => 'Réponse texte.']))]);

        $result = $this->provider()->chatWithTools($this->messages(), $this->tools());

        $this->assertSame('Réponse texte.', $result['content']);
        $this->assertSame([], $result['tool_calls']);
        $this->assertSame('stop', $result['finish_reason']);
        $this->assertSame([
            'prompt_tokens' => 11,
            'completion_tokens' => 7,
            'total_tokens' => 18,
        ], $result['usage']);
        $this->assertSame(self::MODEL, $result['model']);
        Http::assertSent(function (ClientRequest $request): bool {
            $data = $request->data();

            return ($data['temperature'] ?? null) === 0.2
                && ($data['reasoning_effort'] ?? null) === 'low'
                && ($data['parallel_tool_calls'] ?? null) === false
                && ($data['tool_choice'] ?? null) === 'auto';
        });
    }

    public function test_valid_tool_call_returns_decoded_arguments(): void
    {
        Http::fake(['*' => Http::response($this->completion([
            'content' => null,
            'tool_calls' => [[
                'id' => 'call_valid_1',
                'type' => 'function',
                'function' => ['name' => 'get_course_structure', 'arguments' => '{"course_id":42}'],
            ]],
        ], 'tool_calls'))]);

        $result = $this->provider()->chatWithTools($this->messages(), $this->tools());

        $this->assertSame([[
            'id' => 'call_valid_1',
            'name' => 'get_course_structure',
            'arguments' => ['course_id' => 42],
        ]], $result['tool_calls']);
    }

    public function test_request_path_bearer_and_server_side_tool_protections_are_exact(): void
    {
        Http::fake(['*' => Http::response($this->completion(['content' => 'OK']))]);

        $this->provider()->chatWithTools($this->messages(), $this->tools(), [
            'temperature' => 0.4,
            'max_completion_tokens' => 256,
            'reasoning_effort' => 'medium',
            'parallel_tool_calls' => true,
            'tool_choice' => 'required',
        ]);

        Http::assertSent(function (ClientRequest $request): bool {
            $data = $request->data();

            return $request->url() === self::URL
                && $request->hasHeader('Authorization', 'Bearer '.self::TOKEN)
                && ($data['parallel_tool_calls'] ?? null) === false
                && ($data['tool_choice'] ?? null) === 'auto'
                && ($data['temperature'] ?? null) === 0.4
                && ($data['max_completion_tokens'] ?? null) === 256
                && ($data['reasoning_effort'] ?? null) === 'medium';
        });
    }

    public function test_agent_configuration_is_independent_from_the_existing_ai_provider(): void
    {
        config(['services.ai.provider' => 'unsupported', 'services.ai.api_key' => null]);
        Http::fake(['*' => Http::response($this->completion(['content' => 'Agent indépendant.']))]);

        $result = $this->provider()->chatWithTools($this->messages(), $this->tools());

        $this->assertSame('Agent indépendant.', $result['content']);
        Http::assertSentCount(1);
    }

    public function test_invalid_tool_arguments_are_rejected(): void
    {
        Http::fake(['*' => Http::response($this->completion([
            'content' => null,
            'tool_calls' => [[
                'id' => 'call_invalid_args',
                'type' => 'function',
                'function' => ['name' => 'get_course_structure', 'arguments' => '{invalid'],
            ]],
        ], 'tool_calls'))]);

        $this->assertAgentException(
            fn () => $this->provider()->chatWithTools($this->messages(), $this->tools()),
            CloudflareAIException::CATEGORY_INVALID_TOOL_ARGUMENTS,
        );
    }

    public function test_non_object_tool_arguments_are_rejected(): void
    {
        Http::fake(['*' => Http::response($this->completion([
            'content' => null,
            'tool_calls' => [[
                'id' => 'call_array_args',
                'type' => 'function',
                'function' => ['name' => 'get_course_structure', 'arguments' => '[1,2]'],
            ]],
        ], 'tool_calls'))]);

        $this->assertAgentException(
            fn () => $this->provider()->chatWithTools($this->messages(), $this->tools()),
            CloudflareAIException::CATEGORY_INVALID_TOOL_ARGUMENTS,
        );
    }

    public function test_missing_choices_and_invalid_json_responses_are_rejected(): void
    {
        foreach ([
            Http::response(['usage' => []]),
            Http::response('not-json', 200, ['Content-Type' => 'application/json']),
        ] as $response) {
            Http::fake(['*' => $response]);
            $this->assertAgentException(
                fn () => $this->provider()->chatWithTools($this->messages(), $this->tools()),
                CloudflareAIException::CATEGORY_INVALID_RESPONSE,
            );
        }
    }

    public function test_tool_call_requires_a_non_empty_id(): void
    {
        Http::fake(['*' => Http::response($this->completion([
            'content' => null,
            'tool_calls' => [[
                'id' => '',
                'type' => 'function',
                'function' => ['name' => 'get_course_structure', 'arguments' => '{}'],
            ]],
        ], 'tool_calls'))]);

        $this->assertAgentException(
            fn () => $this->provider()->chatWithTools($this->messages(), $this->tools()),
            CloudflareAIException::CATEGORY_INVALID_RESPONSE,
        );
    }

    public function test_tool_call_name_must_be_declared(): void
    {
        Http::fake(['*' => Http::response($this->completion([
            'content' => null,
            'tool_calls' => [[
                'id' => 'call_1',
                'type' => 'function',
                'function' => ['name' => 'publish_challenge', 'arguments' => '{}'],
            ]],
        ], 'tool_calls'))]);

        $this->assertAgentException(
            fn () => $this->provider()->chatWithTools($this->messages(), $this->tools()),
            CloudflareAIException::CATEGORY_UNKNOWN_TOOL,
        );
    }

    public function test_tool_call_requires_a_non_empty_function_name(): void
    {
        Http::fake(['*' => Http::response($this->completion([
            'content' => null,
            'tool_calls' => [[
                'id' => 'call_empty_name',
                'type' => 'function',
                'function' => ['name' => ' ', 'arguments' => '{}'],
            ]],
        ], 'tool_calls'))]);

        $this->assertAgentException(
            fn () => $this->provider()->chatWithTools($this->messages(), $this->tools()),
            CloudflareAIException::CATEGORY_INVALID_RESPONSE,
        );
    }

    #[DataProvider('providerErrors')]
    public function test_http_errors_are_categorized_without_exposing_response_bodies(
        int $status,
        string $category,
    ): void {
        Http::fake(['*' => Http::response(['error' => 'private-provider-body'], $status)]);

        try {
            $this->provider()->chatWithTools($this->messages(), $this->tools());
            $this->fail('Expected a categorized provider exception.');
        } catch (CloudflareAIException $exception) {
            $this->assertSame($category, $exception->category);
            $this->assertSame($status, $exception->status);
            $this->assertStringNotContainsString(self::TOKEN, $exception->getMessage());
            $this->assertStringNotContainsString('private-provider-body', $exception->getMessage());
        }

        Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context): bool {
            $entry = json_encode([$message, $context]);

            return ! str_contains((string) $entry, self::TOKEN)
                && ! str_contains((string) $entry, 'private-provider-body')
                && ! str_contains((string) $entry, 'Analyse ce cours.');
        });
    }

    public static function providerErrors(): array
    {
        return [
            'HTTP 400' => [400, CloudflareAIException::CATEGORY_BAD_REQUEST],
            'HTTP 401' => [401, CloudflareAIException::CATEGORY_AUTH],
            'HTTP 403' => [403, CloudflareAIException::CATEGORY_AUTH],
            'HTTP 404' => [404, CloudflareAIException::CATEGORY_ACCOUNT_OR_MODEL_NOT_FOUND],
            'HTTP 429' => [429, CloudflareAIException::CATEGORY_RATE_LIMIT],
            'HTTP 500' => [500, CloudflareAIException::CATEGORY_PROVIDER_UNAVAILABLE],
        ];
    }

    public function test_connection_timeout_is_categorized_and_sanitized(): void
    {
        Http::fake(function (): never {
            throw new ConnectionException('timeout containing sensitive transport details');
        });

        try {
            $this->provider()->chatWithTools($this->messages(), $this->tools());
            $this->fail('Expected a network exception.');
        } catch (CloudflareAIException $exception) {
            $this->assertSame(CloudflareAIException::CATEGORY_NETWORK, $exception->category);
            $this->assertStringNotContainsString(self::TOKEN, $exception->getMessage());
            $this->assertStringNotContainsString('sensitive transport details', $exception->getMessage());
        }
    }

    public function test_generate_response_keeps_its_existing_openai_behavior(): void
    {
        config([
            'services.ai.provider' => 'openai',
            'services.ai.api_key' => 'test-existing-ai-key',
            'services.ai.model' => 'existing-chat-model',
            'services.ai.base_url' => 'https://openai-compatible.invalid/v1',
            'services.ai.timeout' => 9,
        ]);
        Http::fake(['*' => Http::response(['choices' => [[
            'message' => ['content' => 'Réponse existante.'],
        ]]])]);

        $result = $this->provider()->generateResponse('Contexte', [
            ['role' => 'user', 'content' => 'Bonjour'],
        ]);

        $this->assertSame('Réponse existante.', $result);
        Http::assertSent(function (ClientRequest $request): bool {
            return $request->url() === 'https://openai-compatible.invalid/v1/chat/completions'
                && $request->data()['messages'] === [
                    ['role' => 'system', 'content' => 'Contexte'],
                    ['role' => 'user', 'content' => 'Bonjour'],
                ];
        });
    }

    private function configureAgent(array $overrides = []): void
    {
        config(['services.agent_ai' => array_merge([
            'provider' => 'cloudflare',
            'account_id' => self::ACCOUNT,
            'api_token' => self::TOKEN,
            'model' => self::MODEL,
            'base_url' => 'https://api.cloudflare.com/client/v4',
            'timeout' => 6,
            'max_tool_calls' => 8,
            'reasoning_effort' => 'low',
        ], $overrides)]);
    }

    private function provider(): AIProviderService
    {
        return new AIProviderService();
    }

    private function messages(): array
    {
        return [['role' => 'user', 'content' => 'Analyse ce cours.']];
    }

    private function tools(): array
    {
        return [[
            'type' => 'function',
            'function' => [
                'name' => 'get_course_structure',
                'description' => 'Read a course structure.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => ['course_id' => ['type' => 'integer']],
                    'required' => ['course_id'],
                    'additionalProperties' => false,
                ],
            ],
        ]];
    }

    private function completion(array $message, ?string $finishReason = 'stop'): array
    {
        return [
            'id' => 'chatcmpl-test',
            'model' => self::MODEL,
            'choices' => [[
                'index' => 0,
                'message' => array_merge(['role' => 'assistant', 'content' => null], $message),
                'finish_reason' => $finishReason,
            ]],
            'usage' => ['prompt_tokens' => 11, 'completion_tokens' => 7, 'total_tokens' => 18],
        ];
    }

    private function assertAgentException(callable $callback, string $category): void
    {
        try {
            $callback();
            $this->fail('Expected CloudflareAIException.');
        } catch (CloudflareAIException $exception) {
            $this->assertSame($category, $exception->category);
        }
    }
}
