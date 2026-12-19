<?php

namespace Tests\Feature\AI;

use App\Services\AI\Analysis\CloudflareAnalysisAdapter;
use App\Services\AI\CloudflareAIClient;
use PHPUnit\Framework\TestCase;

class CloudflareAnalysisAdapterTest extends TestCase
{
    public function test_it_generates_schema_validated_pedagogical_analysis_with_cloudflare(): void
    {
        $client = new class([
            'account_id' => 'test-account',
            'api_token' => 'test-token',
            'model' => '@cf/test-model',
        ]) extends CloudflareAIClient {
            public array $call = [];

            public function generateJSON(string $prompt, array $schema, array $options = []): array
            {
                $this->call = compact('prompt', 'schema', 'options');

                return [
                    'summary' => 'Progression régulière.',
                    'performance_level' => 'BON',
                    'mastered_concepts' => ['Bases'],
                    'weak_concepts' => [],
                    'recurring_errors' => [],
                    'learning_difficulties' => [],
                    'recommendations' => ['Continuer les exercices.'],
                    'chapters_to_review' => [],
                    'suggested_difficulty' => 'MOYENNE',
                    'confidence' => 0.8,
                    'data_limitations' => [],
                ];
            }
        };
        $adapter = new CloudflareAnalysisAdapter($client);

        $result = $adapter->analyze('Réponds en JSON.', ['etudiant' => ['nom' => 'Test']]);

        $this->assertSame('cloudflare', $adapter->getProviderName());
        $this->assertSame('@cf/test-model', $adapter->getModelName());
        $this->assertTrue($adapter->isConfigured());
        $this->assertSame('BON', $result['performance_level']);
        $this->assertContains('performance_level', $client->call['schema']['required']);
        $this->assertStringContainsString('Schéma JSON strict', $client->call['options']['system']);
        $this->assertStringContainsString('"nom":"Test"', $client->call['prompt']);
    }
}
