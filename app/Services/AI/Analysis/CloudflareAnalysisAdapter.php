<?php

namespace App\Services\AI\Analysis;

use App\Exceptions\AIProviderException;
use App\Services\AI\CloudflareAIClient;
use RuntimeException;

class CloudflareAnalysisAdapter implements AIProviderInterface
{
    public function __construct(private readonly ?CloudflareAIClient $client = null)
    {
    }

    public function isConfigured(): bool
    {
        return $this->client()->isConfigured();
    }

    public function getProviderName(): string
    {
        return 'cloudflare';
    }

    public function getModelName(): string
    {
        return $this->client()->getModelName();
    }

    public function analyze(string $systemPrompt, array $pedagogicalData): array
    {
        $list = ['type' => 'array', 'items' => ['type' => 'string'], 'maxItems' => 20];
        $schema = [
            'type' => 'object',
            'required' => [
                'summary',
                'performance_level',
                'mastered_concepts',
                'weak_concepts',
                'recurring_errors',
                'learning_difficulties',
                'recommendations',
                'chapters_to_review',
                'suggested_difficulty',
                'confidence',
                'data_limitations',
            ],
            'properties' => [
                'summary' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 2000],
                'performance_level' => [
                    'type' => 'string',
                    'enum' => ['AVANCE', 'BON', 'MOYEN', 'EN_DIFFICULTE', 'CRITIQUE', 'NON_EVALUABLE'],
                ],
                'mastered_concepts' => $list,
                'weak_concepts' => $list,
                'recurring_errors' => $list,
                'learning_difficulties' => $list,
                'recommendations' => $list,
                'chapters_to_review' => $list,
                'suggested_difficulty' => ['type' => 'string', 'enum' => ['FACILE', 'MOYENNE', 'DIFFICILE']],
                'confidence' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1],
                'data_limitations' => $list,
            ],
        ];
        $prompt = json_encode([
            'instruction' => 'Analyse les données pédagogiques fournies et retourne une évaluation factuelle.',
            'data' => $pedagogicalData,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        try {
            return $this->client()->generateJSON($prompt, $schema, [
                'system' => $systemPrompt."\nSchéma JSON strict : ".json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'temperature' => 0.2,
                'max_completion_tokens' => 2048,
            ]);
        } catch (RuntimeException) {
            throw new AIProviderException('Cloudflare a retourné une analyse JSON invalide.');
        }
    }

    private function client(): CloudflareAIClient
    {
        return $this->client ?? new CloudflareAIClient;
    }
}
