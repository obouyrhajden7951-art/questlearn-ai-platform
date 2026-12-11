<?php

namespace App\Services\AI\Analysis;

use App\Exceptions\AIProviderException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiAnalysisAdapter implements AIProviderInterface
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
        $this->model = $model ?? config('services.ai.model', env('AI_MODEL', 'gemini-1.5-flash'));
        $this->baseUrl = $baseUrl ?? config('services.ai.base_url', env('AI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'));
        $this->timeout = $timeout;
    }

    public function isConfigured(): bool
    {
        return !empty($this->apiKey);
    }

    public function getProviderName(): string
    {
        return 'gemini';
    }

    public function getModelName(): string
    {
        return $this->model;
    }

    public function analyze(string $systemPrompt, array $pedagogicalData): array
    {
        if (!$this->isConfigured()) {
            throw new AIProviderException("La clé API Gemini (AI_API_KEY) n'est pas configurée dans le fichier d'environnement.");
        }

        $endpoint = rtrim($this->baseUrl, '/') . "/models/{$this->model}:generateContent";

        $promptPayload = [
            'instruction' => 'Analyse pédagogique des données étudiantes ci-dessous. Tu dois obligatoirement répondre sous forme d\'un objet JSON valide et structuré.',
            'data' => $pedagogicalData,
        ];

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $this->apiKey,
                ])
                ->post($endpoint, [
                    'systemInstruction' => [
                        'parts' => [['text' => $systemPrompt]],
                    ],
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => json_encode($promptPayload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'temperature' => 0.2, // Faible température pour analyse factuelle et déterministe
                        'responseMimeType' => 'application/json',
                    ],
                ]);

            if ($response->failed()) {
                Log::warning('Échec de la requête Gemini pour analyse pédagogique.', [
                    'status' => $response->status(),
                ]);
                throw new AIProviderException("Erreur de communication avec le fournisseur Gemini (HTTP {$response->status()}).");
            }

            $rawBody = $response->json();
            $text = $rawBody['candidates'][0]['content']['parts'][0]['text'] ?? null;

            if (empty($text)) {
                throw new AIProviderException("Le modèle Gemini a retourné une réponse vide.");
            }

            // Nettoyage Markdown ```json si présent
            $cleanJson = trim($text);
            if (str_starts_with($cleanJson, '```json')) {
                $cleanJson = substr($cleanJson, 7);
            }
            if (str_starts_with($cleanJson, '```')) {
                $cleanJson = substr($cleanJson, 3);
            }
            if (str_ends_with($cleanJson, '```')) {
                $cleanJson = substr($cleanJson, 0, -3);
            }
            $cleanJson = trim($cleanJson);

            $decoded = json_decode($cleanJson, true);
            if (!is_array($decoded)) {
                throw new AIProviderException("La réponse du modèle n'est pas un JSON valide.");
            }

            return $decoded;
        } catch (AIProviderException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Erreur réseau ou interne Gemini analysis.', ['exception' => $e::class]);
            throw new AIProviderException("Erreur réseau ou indisponibilité du fournisseur Gemini.");
        }
    }
}
