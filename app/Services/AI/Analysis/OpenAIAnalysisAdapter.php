<?php

namespace App\Services\AI\Analysis;

use App\Exceptions\AIProviderException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAIAnalysisAdapter implements AIProviderInterface
{
    protected ?string $apiKey;
    protected string $model;
    protected string $baseUrl;
    protected int $timeout;

    public function __construct(
        ?string $apiKey = null,
        ?string $model = null,
        ?string $baseUrl = null,
        int $timeout = 30
    ) {
        $this->apiKey = $apiKey ?? config('services.ai.api_key', env('AI_API_KEY'));
        $this->model = $model ?? config('services.ai.model', env('AI_MODEL', 'gpt-4o-mini'));
        $this->baseUrl = $baseUrl ?? config('services.ai.base_url', env('AI_BASE_URL', 'https://api.openai.com/v1'));
        $this->timeout = $timeout;
    }

    public function isConfigured(): bool
    {
        return !empty($this->apiKey);
    }

    public function getProviderName(): string
    {
        return 'openai';
    }

    public function getModelName(): string
    {
        return $this->model;
    }

    public function analyze(string $systemPrompt, array $pedagogicalData): array
    {
        if (!$this->isConfigured()) {
            throw new AIProviderException("La clé API OpenAI (AI_API_KEY) n'est pas configurée.");
        }

        $endpoint = rtrim($this->baseUrl, '/') . '/chat/completions';

        $promptPayload = [
            'instruction' => 'Analyse pédagogique des données étudiantes ci-dessous. Tu dois obligatoirement répondre sous forme d\'un objet JSON valide et structuré.',
            'data' => $pedagogicalData,
        ];

        try {
            $response = Http::timeout($this->timeout)
                ->withToken($this->apiKey)
                ->post($endpoint, [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => json_encode($promptPayload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)],
                    ],
                    'temperature' => 0.2,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if ($response->failed()) {
                Log::warning('Échec de la requête OpenAI pour analyse pédagogique.', [
                    'status' => $response->status(),
                ]);
                throw new AIProviderException("Erreur de communication avec le fournisseur OpenAI (HTTP {$response->status()}).");
            }

            $rawBody = $response->json();
            $content = $rawBody['choices'][0]['message']['content'] ?? null;

            if (empty($content)) {
                throw new AIProviderException("Le modèle OpenAI a retourné une réponse vide.");
            }

            $decoded = json_decode($content, true);
            if (!is_array($decoded)) {
                throw new AIProviderException("La réponse du modèle n'est pas un JSON valide.");
            }

            return $decoded;
        } catch (AIProviderException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Erreur réseau ou interne OpenAI analysis.', ['exception' => $e::class]);
            throw new AIProviderException("Erreur réseau ou indisponibilité du fournisseur OpenAI.");
        }
    }
}
