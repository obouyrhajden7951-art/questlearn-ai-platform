<?php

namespace App\Services\AI;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Client Cloudflare Workers AI (surface compatible OpenAI Chat Completions)
 * pour le nouvel Agent administrateur uniquement.
 *
 * Indépendant de AIProviderService et de la configuration services.ai :
 * seuls services.agent_ai est lu. Aucun outil n'est exécuté ici — ce client
 * se contente d'appeler le modèle et de normaliser/valider sa réponse,
 * y compris les tool_calls (l'exécution restera à la charge de Laravel).
 */
class CloudflareAIClient
{
    protected ?string $accountId;

    protected ?string $apiToken;

    protected string $model;

    protected string $baseUrl;

    protected int $timeout;

    protected ?string $reasoningEffort;

    protected int $maxToolCalls;

    /**
     * @param  array<string, mixed>|null  $config  Surcharge optionnelle (tests), sinon services.agent_ai.
     */
    public function __construct(?array $config = null)
    {
        $config ??= (array) config('services.agent_ai', []);

        $this->accountId = $config['account_id'] ?? null;
        $this->apiToken = $config['api_token'] ?? null;
        $this->model = (string) ($config['model'] ?? '');
        $this->baseUrl = rtrim((string) ($config['base_url'] ?? 'https://api.cloudflare.com/client/v4'), '/');
        $this->timeout = max(1, (int) ($config['timeout'] ?? 60));
        $this->reasoningEffort = isset($config['reasoning_effort']) && $config['reasoning_effort'] !== ''
            ? (string) $config['reasoning_effort']
            : null;
        $this->maxToolCalls = max(1, (int) ($config['max_tool_calls'] ?? 8));
    }

    public function isConfigured(): bool
    {
        return ! empty($this->accountId) && ! empty($this->apiToken) && $this->model !== '';
    }

    public function getProviderName(): string
    {
        return 'cloudflare';
    }

    public function getModelName(): string
    {
        return $this->model;
    }

    /**
     * Appel simple (sans outils).
     *
     * @param  array<int, array{role: string, content: mixed}>  $messages
     * @param  array<string, mixed>  $options  temperature, max_completion_tokens, reasoning_effort
     * @return array{content: ?string, tool_calls: list<array{id: string, name: string, arguments: array}>, finish_reason: ?string, usage: array{prompt_tokens: ?int, completion_tokens: ?int, total_tokens: ?int}, model: string}
     */
    public function chat(array $messages, array $options = []): array
    {
        return $this->send($messages, [], $options);
    }

    /**
     * Appel avec outils autorisés (déclarés par l'appelant, jamais exécutés ici).
     * parallel_tool_calls est toujours forcé à false.
     *
     * @param  array<int, array{role: string, content: mixed}>  $messages
     * @param  array<int, array<string, mixed>>  $tools  Format compatible OpenAI
     * @param  array<string, mixed>  $options  temperature, max_completion_tokens, reasoning_effort, tool_choice, max_tool_calls
     * @return array{content: ?string, tool_calls: list<array{id: string, name: string, arguments: array}>, finish_reason: ?string, usage: array{prompt_tokens: ?int, completion_tokens: ?int, total_tokens: ?int}, model: string}
     */
    public function chatWithTools(array $messages, array $tools, array $options = []): array
    {
        return $this->send($messages, $tools, $options);
    }

    /**
     * @param  array<int, array{role: string, content: mixed}>  $messages
     * @param  array<int, array<string, mixed>>  $tools
     * @param  array<string, mixed>  $options
     */
    private function send(array $messages, array $tools, array $options): array
    {
        if (! $this->isConfigured()) {
            throw new CloudflareAIException(
                "L'agent IA Cloudflare n'est pas configuré (account_id, token ou modèle manquant).",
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
            $name = $tool['function']['name'] ?? $tool['name'] ?? null;
            if (! is_string($name) || $name === '') {
                throw new CloudflareAIException(
                    'Un outil déclaré est invalide (nom manquant).',
                    CloudflareAIException::CATEGORY_BAD_REQUEST,
                    400
                );
            }
            $declaredToolNames[] = $name;
        }

        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'stream' => false,
            'temperature' => $options['temperature'] ?? 0.2,
        ];

        $reasoningEffort = $options['reasoning_effort'] ?? $this->reasoningEffort;
        if (is_string($reasoningEffort) && $reasoningEffort !== '') {
            $payload['reasoning_effort'] = $reasoningEffort;
        }

        if (isset($options['max_completion_tokens'])) {
            $payload['max_completion_tokens'] = (int) $options['max_completion_tokens'];
        }

        if ($tools !== []) {
            $payload['tools'] = $tools;
            $payload['tool_choice'] = $options['tool_choice'] ?? 'auto';
            $payload['parallel_tool_calls'] = false;
        }

        $url = $this->baseUrl.'/accounts/'.rawurlencode((string) $this->accountId).'/ai/v1/chat/completions';

        try {
            $response = Http::acceptJson()
                ->withToken($this->apiToken)
                ->timeout($this->timeout)
                ->post($url, $payload);
        } catch (ConnectionException) {
            Log::warning('Échec de la requête Cloudflare Workers AI.', [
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
                default => CloudflareAIException::CATEGORY_PROVIDER_UNAVAILABLE,
            };

            Log::warning('Échec de la requête Cloudflare Workers AI.', [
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
        if (! is_array($decoded)) {
            throw $this->invalidResponse();
        }

        // Tolérance à l'enveloppe native Workers AI {success, result:{...}}.
        if (($decoded['success'] ?? true) === false) {
            throw $this->invalidResponse();
        }
        $completion = isset($decoded['result']) && is_array($decoded['result']) && isset($decoded['result']['choices'])
            ? $decoded['result']
            : $decoded;

        $message = $completion['choices'][0]['message'] ?? null;
        if (! is_array($message)) {
            throw $this->invalidResponse();
        }

        $rawToolCalls = $message['tool_calls'] ?? [];
        if (! is_array($rawToolCalls)) {
            throw $this->invalidResponse();
        }

        $maxToolCalls = isset($options['max_tool_calls'])
            ? max(1, min($this->maxToolCalls, (int) $options['max_tool_calls']))
            : $this->maxToolCalls;

        if (count($rawToolCalls) > $maxToolCalls) {
            throw new CloudflareAIException(
                'Le modèle a demandé plus d\'appels d\'outils que la limite autorisée.',
                CloudflareAIException::CATEGORY_TOOL_LIMIT_EXCEEDED,
                502
            );
        }

        $toolCalls = [];
        foreach ($rawToolCalls as $index => $toolCall) {
            $name = $toolCall['function']['name'] ?? null;
            if (! is_string($name) || $name === '') {
                throw $this->invalidResponse();
            }

            if ($declaredToolNames !== [] && ! in_array($name, $declaredToolNames, true)) {
                throw new CloudflareAIException(
                    "Le modèle a demandé un outil non autorisé : {$name}.",
                    CloudflareAIException::CATEGORY_UNKNOWN_TOOL,
                    502
                );
            }

            $arguments = $toolCall['function']['arguments'] ?? null;
            if (is_string($arguments)) {
                $decodedArguments = json_decode($arguments, true);
                if (! is_array($decodedArguments)) {
                    throw new CloudflareAIException(
                        'Les arguments retournés par le modèle ne sont pas un objet JSON valide.',
                        CloudflareAIException::CATEGORY_INVALID_TOOL_ARGUMENTS,
                        502
                    );
                }
                $arguments = $decodedArguments;
            }
            if (! is_array($arguments)) {
                throw new CloudflareAIException(
                    'Les arguments retournés par le modèle sont invalides.',
                    CloudflareAIException::CATEGORY_INVALID_TOOL_ARGUMENTS,
                    502
                );
            }

            $toolCalls[] = [
                'id' => is_string($toolCall['id'] ?? null) && $toolCall['id'] !== ''
                    ? $toolCall['id']
                    : 'call_'.$index,
                'name' => $name,
                'arguments' => $arguments,
            ];
        }

        $usage = $completion['usage'] ?? [];

        return [
            'content' => isset($message['content']) && is_string($message['content']) ? $message['content'] : null,
            'tool_calls' => $toolCalls,
            'finish_reason' => isset($completion['choices'][0]['finish_reason']) && is_string($completion['choices'][0]['finish_reason'])
                ? $completion['choices'][0]['finish_reason']
                : null,
            'usage' => [
                'prompt_tokens' => isset($usage['prompt_tokens']) ? (int) $usage['prompt_tokens'] : null,
                'completion_tokens' => isset($usage['completion_tokens']) ? (int) $usage['completion_tokens'] : null,
                'total_tokens' => isset($usage['total_tokens']) ? (int) $usage['total_tokens'] : null,
            ],
            'model' => isset($completion['model']) && is_string($completion['model']) ? $completion['model'] : $this->model,
        ];
    }

    private function invalidResponse(): CloudflareAIException
    {
        return new CloudflareAIException(
            'Le fournisseur IA Cloudflare a retourné une réponse invalide.',
            CloudflareAIException::CATEGORY_INVALID_RESPONSE,
            502
        );
    }
}
