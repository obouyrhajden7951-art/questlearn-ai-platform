<?php

namespace Tests\Unit;

use App\Services\AI\CloudflareAIClient;
use App\Services\AI\CloudflareAIException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

/**
 * Service unique generateJSON : validation de schéma + 1 retry,
 * aucun retry sur les erreurs d'authentification/configuration.
 */
class CloudflareGenerateJsonTest extends TestCase
{
    private CloudflareAIClient $client;

    private array $schema = [
        'type' => 'object',
        'required' => ['titre', 'questions'],
        'properties' => [
            'titre' => ['type' => 'string', 'minLength' => 1],
            'questions' => [
                'type' => 'array',
                'minItems' => 1,
                'items' => [
                    'type' => 'object',
                    'required' => ['enonce'],
                    'properties' => [
                        'enonce' => ['type' => 'string', 'minLength' => 3],
                    ],
                ],
            ],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = new CloudflareAIClient([
            'account_id' => 'acct-test',
            'api_token' => 'tok-test',
            'model' => '@cf/test-model',
            'base_url' => 'https://api.cloudflare.com/client/v4',
            'timeout' => 10,
        ]);
    }

    private function completion(string $content): array
    {
        return ['choices' => [['message' => ['content' => $content], 'finish_reason' => 'stop']]];
    }

    public function test_generate_json_returns_validated_payload(): void
    {
        Http::fake(['api.cloudflare.com/*' => Http::response(
            $this->completion('```json {"titre":"Volcans","questions":[{"enonce":"Que voir ?"}]} ```'),
            200,
        )]);

        $result = $this->client->generateJSON('Génère un quiz', $this->schema);

        $this->assertSame('Volcans', $result['titre']);
        Http::assertSentCount(1);
    }

    public function test_generate_json_retries_once_after_invalid_json(): void
    {
        Http::fakeSequence()
            ->push($this->completion('pas du tout du JSON'), 200)
            ->push($this->completion('{"titre":"Volcans","questions":[{"enonce":"Que voir ?"}]}'), 200);

        $result = $this->client->generateJSON('Génère un quiz', $this->schema);

        $this->assertSame('Volcans', $result['titre']);
        Http::assertSentCount(2);
    }

    public function test_generate_json_retries_once_after_schema_violation(): void
    {
        Http::fakeSequence()
            ->push($this->completion('{"titre":"Sans questions"}'), 200)
            ->push($this->completion('{"titre":"Volcans","questions":[{"enonce":"Que voir ?"}]}'), 200);

        $result = $this->client->generateJSON('Génère un quiz', $this->schema);

        $this->assertSame('Volcans', $result['titre']);
        Http::assertSentCount(2);
    }

    public function test_generate_json_gives_up_after_two_invalid_responses(): void
    {
        Http::fake(['api.cloudflare.com/*' => Http::response($this->completion('toujours pas JSON'), 200)]);

        try {
            $this->client->generateJSON('Génère un quiz', $this->schema);
            $this->fail('RuntimeException attendue');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('JSON', $exception->getMessage());
        }

        Http::assertSentCount(2);
    }

    public function test_generate_json_does_not_retry_on_auth_error(): void
    {
        Http::fake(['api.cloudflare.com/*' => Http::response(['success' => false, 'errors' => [['code' => 10000]]], 401)]);

        try {
            $this->client->generateJSON('Génère un quiz', $this->schema);
            $this->fail('CloudflareAIException attendue');
        } catch (CloudflareAIException $exception) {
            $this->assertSame(CloudflareAIException::CATEGORY_AUTH, $exception->category);
        }

        Http::assertSentCount(1);
    }

    public function test_generate_json_without_configuration_throws_config_missing(): void
    {
        $client = new CloudflareAIClient([
            'account_id' => '',
            'api_token' => '',
            'model' => '@cf/test-model',
            'base_url' => 'https://api.cloudflare.com/client/v4',
            'timeout' => 10,
        ]);

        try {
            $client->generateJSON('Génère', $this->schema);
            $this->fail('CloudflareAIException attendue');
        } catch (CloudflareAIException $exception) {
            $this->assertSame(CloudflareAIException::CATEGORY_CONFIG_MISSING, $exception->category);
        }

        Http::assertNothingSent();
    }
}
