<?php

namespace App\Services\AI;

use App\Exceptions\AIProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIProviderService implements AIServiceInterface
{
    protected ?string $provider;
    protected ?string $apiKey;
    protected string $model;
    protected string $baseUrl;
    protected int $timeout;

    public function __construct()
    {
        $this->provider = config('services.ai.provider', env('AI_PROVIDER'));
        $this->apiKey = config('services.ai.api_key', env('AI_API_KEY'));
        $this->model = config('services.ai.model', env('AI_MODEL', 'gemini-3.5-flash'));
        $this->baseUrl = config('services.ai.base_url', env('AI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'));
        $this->timeout = (int) config('services.ai.timeout', env('AI_TIMEOUT', 30));
    }

    public function isConfigured(): bool
    {
        return !empty($this->apiKey);
    }

    /**
     * Make an agent-only OpenAI-compatible Cloudflare tool-calling request.
     * This configuration is deliberately independent from services.ai.
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<int, array<string, mixed>>  $tools
     * @param  array<string, mixed>  $options
     * @return array{content: ?string, tool_calls: list<array{id: string, name: string, arguments: array}>, finish_reason: ?string, usage: array{prompt_tokens: ?int, completion_tokens: ?int, total_tokens: ?int}, model: string}
     *
     * @throws CloudflareAIException
     */
    public function chatWithTools(array $messages, array $tools, array $options = []): array
    {
        $config = (array) config('services.agent_ai', []);
        $provider = $config['provider'] ?? null;
        $accountId = $config['account_id'] ?? null;
        $apiToken = $config['api_token'] ?? null;
        $model = $config['model'] ?? null;
        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');

        if ($provider !== 'cloudflare'
            || ! is_string($accountId) || trim($accountId) === ''
            || ! is_string($apiToken) || trim($apiToken) === ''
            || ! is_string($model) || trim($model) === ''
            || $baseUrl === '') {
            throw new CloudflareAIException(
                "L'agent IA Cloudflare n'est pas configuré.",
                CloudflareAIException::CATEGORY_CONFIG_MISSING
            );
        }

        $baseUrlParts = parse_url($baseUrl);
        if (! is_array($baseUrlParts)
            || ($baseUrlParts['scheme'] ?? null) !== 'https'
            || empty($baseUrlParts['host'])
            || isset($baseUrlParts['user'])
            || isset($baseUrlParts['pass'])
            || isset($baseUrlParts['query'])
            || isset($baseUrlParts['fragment'])) {
            throw new CloudflareAIException(
                "La configuration de l'agent IA Cloudflare est invalide.",
                CloudflareAIException::CATEGORY_CONFIG_MISSING
            );
        }

        if ($messages === []) {
            throw new CloudflareAIException(
                'Aucun message à envoyer au fournisseur IA.',
                CloudflareAIException::CATEGORY_BAD_REQUEST,
                400
            );
        }

        $declaredToolNames = [];
        foreach ($tools as $tool) {
            $name = is_array($tool) && is_array($tool['function'] ?? null)
                ? ($tool['function']['name'] ?? null)
                : null;
            if (! is_string($name) || trim($name) === '') {
                throw new CloudflareAIException(
                    'Un outil déclaré est invalide (nom manquant).',
                    CloudflareAIException::CATEGORY_BAD_REQUEST,
                    400
                );
            }
            $declaredToolNames[] = $name;
        }

        $timeout = max(1, (int) ($config['timeout'] ?? 60));
        $maxToolCalls = max(1, (int) ($config['max_tool_calls'] ?? 8));
        $reasoningEffort = $options['reasoning_effort'] ?? $config['reasoning_effort'] ?? 'low';
        if (! is_string($reasoningEffort) || trim($reasoningEffort) === '') {
            $reasoningEffort = 'low';
        }

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'tools' => $tools,
            'tool_choice' => 'auto',
            'parallel_tool_calls' => false,
            'stream' => false,
            'temperature' => $options['temperature'] ?? 0.2,
            'reasoning_effort' => $reasoningEffort,
        ];
        if (isset($options['max_completion_tokens'])) {
            $payload['max_completion_tokens'] = (int) $options['max_completion_tokens'];
        }

        $url = $baseUrl.'/accounts/'.rawurlencode($accountId).'/ai/v1/chat/completions';
        try {
            $response = Http::acceptJson()
                ->withToken($apiToken)
                ->timeout($timeout)
                ->post($url, $payload);
        } catch (ConnectionException) {
            Log::warning('Échec de la requête de l’agent IA Cloudflare.', [
                'category' => CloudflareAIException::CATEGORY_NETWORK,
                'status' => null,
            ]);

            throw new CloudflareAIException(
                'Le service IA Cloudflare est momentanément inaccessible.',
                CloudflareAIException::CATEGORY_NETWORK
            );
        }

        if (! $response->successful()) {
            $status = $response->status();
            $category = match (true) {
                $status === 400 => CloudflareAIException::CATEGORY_BAD_REQUEST,
                $status === 401 || $status === 403 => CloudflareAIException::CATEGORY_AUTH,
                $status === 404 => CloudflareAIException::CATEGORY_ACCOUNT_OR_MODEL_NOT_FOUND,
                $status === 429 => CloudflareAIException::CATEGORY_RATE_LIMIT,
                $status >= 500 => CloudflareAIException::CATEGORY_PROVIDER_UNAVAILABLE,
                default => CloudflareAIException::CATEGORY_BAD_REQUEST,
            };
            Log::warning('Échec de la requête de l’agent IA Cloudflare.', [
                'category' => $category,
                'status' => $status,
            ]);

            throw new CloudflareAIException(
                "Le fournisseur IA Cloudflare a retourné une erreur (HTTP {$status}).",
                $category,
                $status
            );
        }

        $decoded = $response->json();
        if (! is_array($decoded) || ($decoded['success'] ?? true) === false) {
            throw $this->invalidCloudflareAgentResponse();
        }
        $completion = isset($decoded['result']) && is_array($decoded['result']) && isset($decoded['result']['choices'])
            ? $decoded['result']
            : $decoded;
        $choices = $completion['choices'] ?? null;
        $choice = is_array($choices) ? ($choices[0] ?? null) : null;
        $message = is_array($choice) ? ($choice['message'] ?? null) : null;
        if (! is_array($message)) {
            throw $this->invalidCloudflareAgentResponse();
        }

        $content = $message['content'] ?? null;
        $finishReason = $choice['finish_reason'] ?? null;
        $rawToolCalls = $message['tool_calls'] ?? [];
        $usage = $completion['usage'] ?? [];
        $responseModel = $completion['model'] ?? $model;
        if ((! is_string($content) && $content !== null)
            || (! is_string($finishReason) && $finishReason !== null)
            || ! is_array($rawToolCalls)
            || ! is_array($usage)
            || ! is_string($responseModel)) {
            throw $this->invalidCloudflareAgentResponse();
        }

        if (count($rawToolCalls) > $maxToolCalls) {
            throw new CloudflareAIException(
                'Le modèle a demandé plus d’appels d’outils que la limite autorisée.',
                CloudflareAIException::CATEGORY_TOOL_LIMIT_EXCEEDED,
                502
            );
        }

        $toolCalls = [];
        foreach ($rawToolCalls as $toolCall) {
            if (! is_array($toolCall)
                || ! is_string($toolCall['id'] ?? null)
                || trim($toolCall['id']) === ''
                || ($toolCall['type'] ?? null) !== 'function'
                || ! is_array($toolCall['function'] ?? null)) {
                throw $this->invalidCloudflareAgentResponse();
            }

            $name = $toolCall['function']['name'] ?? null;
            if (! is_string($name) || trim($name) === '') {
                throw $this->invalidCloudflareAgentResponse();
            }
            if (! in_array($name, $declaredToolNames, true)) {
                throw new CloudflareAIException(
                    'Le modèle a demandé un outil non autorisé.',
                    CloudflareAIException::CATEGORY_UNKNOWN_TOOL,
                    502
                );
            }

            $rawArguments = $toolCall['function']['arguments'] ?? null;
            if (! is_string($rawArguments)) {
                throw new CloudflareAIException(
                    'Les arguments retournés par le modèle sont invalides.',
                    CloudflareAIException::CATEGORY_INVALID_TOOL_ARGUMENTS,
                    502
                );
            }
            try {
                $argumentObject = json_decode($rawArguments, false, 512, JSON_THROW_ON_ERROR);
                $arguments = json_decode($rawArguments, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                throw new CloudflareAIException(
                    'Les arguments retournés par le modèle ne sont pas un objet JSON valide.',
                    CloudflareAIException::CATEGORY_INVALID_TOOL_ARGUMENTS,
                    502
                );
            }
            if (! is_object($argumentObject) || ! is_array($arguments)) {
                throw new CloudflareAIException(
                    'Les arguments retournés par le modèle ne sont pas un objet JSON valide.',
                    CloudflareAIException::CATEGORY_INVALID_TOOL_ARGUMENTS,
                    502
                );
            }

            $toolCalls[] = [
                'id' => $toolCall['id'],
                'name' => $name,
                'arguments' => $arguments,
            ];
        }

        $usageValues = [];
        foreach (['prompt_tokens', 'completion_tokens', 'total_tokens'] as $key) {
            $value = $usage[$key] ?? null;
            if ($value !== null && (! is_numeric($value) || (int) $value < 0)) {
                throw $this->invalidCloudflareAgentResponse();
            }
            $usageValues[$key] = $value === null ? null : (int) $value;
        }

        return [
            'content' => $content,
            'tool_calls' => $toolCalls,
            'finish_reason' => $finishReason,
            'usage' => $usageValues,
            'model' => $responseModel,
        ];
    }

    private function invalidCloudflareAgentResponse(): CloudflareAIException
    {
        return new CloudflareAIException(
            'Le fournisseur IA Cloudflare a retourné une réponse invalide.',
            CloudflareAIException::CATEGORY_INVALID_RESPONSE,
            502
        );
    }

    public function generateResponse(string $systemPrompt, array $messages, array $options = []): string
    {
        if (!$this->isConfigured()) {
            throw new AIProviderException(
                "Le service d'assistance IA n'est pas configuré. Veuillez définir la variable AI_API_KEY dans votre fichier .env."
            );
        }

        if (! in_array($this->provider, ['openai', 'gemini'], true)) {
            throw new AIProviderException('Le fournisseur IA configuré n’est pas pris en charge.');
        }

        $wantsJson = ($options['json'] ?? false) === true;

        try {
            // Support générique OpenAI / Gemini HTTP
            if ($this->provider === 'openai') {
                $payloadMessages = [
                    ['role' => 'system', 'content' => $systemPrompt]
                ];
                foreach ($messages as $msg) {
                    $payloadMessages[] = [
                        'role' => ($msg['role'] === 'ETUDIANT' || $msg['role'] === 'user') ? 'user' : 'assistant',
                        'content' => $msg['content'],
                    ];
                }

                $response = Http::timeout($this->timeout)
                    ->withToken($this->apiKey)
                    ->post(rtrim($this->baseUrl, '/') . '/chat/completions', array_filter([
                        'model' => $this->model,
                        'messages' => $payloadMessages,
                        'temperature' => 0.7,
                        'response_format' => $wantsJson ? ['type' => 'json_object'] : null,
                    ], static fn ($value) => $value !== null));

                if ($response->failed()) {
                    Log::warning('Échec de la requête au fournisseur OpenAI.', ['status' => $response->status()]);
                    throw new AIProviderException("Erreur de communication avec le fournisseur d'IA OpenAI.");
                }

                $json = $response->json();
                return $json['choices'][0]['message']['content'] ?? "Désolé, aucune réponse générée.";
            }

            // Défaut : Gemini API compatible
            $contents = [];
            foreach ($messages as $msg) {
                $role = ($msg['role'] === 'ETUDIANT' || $msg['role'] === 'user') ? 'user' : 'model';
                $contents[] = [
                    'role' => $role,
                    'parts' => [['text' => $msg['content']]],
                ];
            }

            $endpoint = rtrim($this->baseUrl, '/') . "/models/{$this->model}:generateContent";

            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $this->apiKey,
                ])
                ->post($endpoint, [
                    'systemInstruction' => [
                        'parts' => [['text' => $systemPrompt]],
                    ],
                    'contents' => $contents,
                    'generationConfig' => array_filter([
                        'temperature' => 0.7,
                        // JSON pur (sans balises Markdown), uniquement quand l'appelant l'exige.
                        'responseMimeType' => $wantsJson ? 'application/json' : null,
                    ], static fn ($value) => $value !== null),
                ]);

            if ($response->failed()) {
                Log::warning('Échec de la requête au fournisseur Gemini.', ['status' => $response->status()]);
                throw new AIProviderException("Erreur de communication avec le fournisseur d'IA.");
            }

            $json = $response->json();
            return $json['candidates'][0]['content']['parts'][0]['text'] ?? "Désolé, aucune réponse générée.";

        } catch (AIProviderException $e) {
            throw $e;
        } catch (\Throwable $e) {
            // Exception messages can contain request URLs or other provider details.
            Log::error('Erreur réseau ou interne dans AIProviderService.', ['exception' => $e::class]);
            throw new AIProviderException("Le service d'assistance IA a rencontré une erreur réseau ou interne.");
        }
    }
}
