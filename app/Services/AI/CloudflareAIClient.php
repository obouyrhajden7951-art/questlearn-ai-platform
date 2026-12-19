<?php

namespace App\Services\AI;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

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

    protected JsonSchemaValidator $schemaValidator;

    /**
     * @param  array<string, mixed>|null  $config  Surcharge optionnelle (tests), sinon services.agent_ai.
     */
    public function __construct(?array $config = null, ?JsonSchemaValidator $validator = null)
    {
        $this->schemaValidator = $validator ?? new JsonSchemaValidator();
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
     * Liste les modèles de génération de texte réellement disponibles dans le compte Cloudflare,
     * avec repli propre sur le catalogue vérifié lorsque le compte n'est pas interrogé.
     *
     * @return array{source: string, configured: bool, activeModel: string, models: list<array{name: string, description: string, jsonMode: bool}>}
     */
    public function listAvailableModels(): array
    {
        $fallbackCatalog = [
            ['name' => '@cf/meta/llama-3.3-70b-instruct-fp8-fast', 'description' => 'Meta Llama 3.3 70B FP8 Fast (JSON Mode natif)', 'jsonMode' => true],
            ['name' => '@cf/meta/llama-3.1-8b-instruct', 'description' => 'Meta Llama 3.1 8B Instruct (rapide, JSON Mode natif)', 'jsonMode' => true],
            ['name' => '@cf/deepseek-ai/deepseek-r1-distill-qwen-32b', 'description' => 'DeepSeek R1 Distill Qwen 32B (JSON Mode)', 'jsonMode' => true],
            ['name' => '@hf/thebloke/deepseek-coder-6.7b-instruct-awq', 'description' => 'DeepSeek Coder 6.7B Instruct (défis code)', 'jsonMode' => true],
            ['name' => '@cf/meta/llama-3.2-3b-instruct', 'description' => 'Meta Llama 3.2 3B Instruct', 'jsonMode' => false],
        ];

        if (! $this->isConfigured()) {
            return [
                'source' => 'catalog_offline',
                'configured' => false,
                'activeModel' => $this->model,
                'models' => $fallbackCatalog,
            ];
        }

        try {
            $url = $this->baseUrl.'/accounts/'.rawurlencode((string) $this->accountId).'/ai/models/search?task=Text%20Generation';
            $response = Http::acceptJson()
                ->withToken((string) $this->apiToken)
                ->timeout(min(15, $this->timeout))
                ->get($url);

            if ($response->successful()) {
                $rows = (array) ($response->json('result') ?? []);
                if ($rows !== []) {
                    $models = [];
                    foreach (array_slice($rows, 0, 30) as $row) {
                        if (! is_array($row) || empty($row['name'])) {
                            continue;
                        }
                        $models[] = [
                            'name' => (string) $row['name'],
                            'description' => (string) ($row['description'] ?? $row['name']),
                            'jsonMode' => in_array((string) $row['name'], [
                                '@cf/meta/llama-3.3-70b-instruct-fp8-fast',
                                '@cf/meta/llama-3.1-8b-instruct',
                                '@cf/meta/llama-3-8b-instruct',
                                '@cf/deepseek-ai/deepseek-r1-distill-qwen-32b',
                                '@hf/nousresearch/hermes-2-pro-mistral-7b',
                                '@hf/thebloke/deepseek-coder-6.7b-instruct-awq',
                            ], true),
                        ];
                    }

                    if ($models !== []) {
                        return [
                            'source' => 'cloudflare_account_api',
                            'configured' => true,
                            'activeModel' => $this->model,
                            'models' => $models,
                        ];
                    }
                }
            }
        } catch (\Throwable) {
            // Repli sur le catalogue vérifié sans interrompre l'interface
        }

        return [
            'source' => 'catalog_fallback',
            'configured' => true,
            'activeModel' => $this->model,
            'models' => $fallbackCatalog,
        ];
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
     * Génération structurée unique : demande un JSON conforme au schéma,
     * le décode et le valide (JsonSchemaValidator). Un seul retry en cas de
     * JSON illisible, de schéma non respecté ou d'erreur fournisseur
     * transitoire (réseau, 429, 5xx) ; aucun retry pour les erreurs de
     * configuration/authentification/requête invalide.
     *
     * @param  array<string, mixed>  $schema   Sous-ensemble JSON Schema (type, required, properties, items, enum, bornes)
     * @param  array<string, mixed>  $options  system, temperature, max_completion_tokens
     * @throws CloudflareAIException configuration/auth (relancée immédiate) ou fournisseur après retry
     * @throws RuntimeException       JSON/schéma invalide après retry
     */
    public function generateJSON(string $prompt, array $schema, array $options = []): array
    {
        $messages = [
            [
                'role' => 'system',
                'content' => (string) ($options['system'] ?? "Tu réponds UNIQUEMENT avec un JSON valide conforme au schéma demandé, sans Markdown ni texte autour.\nSchéma JSON : ".json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            ],
            ['role' => 'user', 'content' => $prompt],
        ];
        $chatOptions = [
            'temperature' => $options['temperature'] ?? 0.3,
            'max_completion_tokens' => $options['max_completion_tokens'] ?? 2048,
        ];
        if (! empty($options['model'])) {
            $chatOptions['model'] = (string) $options['model'];
        }
        if (! empty($options['use_response_format'])) {
            $chatOptions['response_format'] = [
                'type' => 'json_schema',
                'json_schema' => $schema,
            ];
        }

        $lastError = null;
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $result = $this->chat($messages, $chatOptions);
                [$ok, $decoded] = $this->decodeJsonContent((string) ($result['content'] ?? ''));

                if (! $ok || ! is_array($decoded)) {
                    throw new RuntimeException('La réponse IA est inexploitable (JSON invalide).');
                }

                $errors = $this->schemaValidator->validate($decoded, $schema);
                if ($errors !== []) {
                    throw new RuntimeException('La réponse IA ne respecte pas le schéma ('.implode(' ; ', array_slice($errors, 0, 5)).').');
                }

                return $decoded;
            } catch (CloudflareAIException $exception) {
                $lastError = $exception;

                $retryable = in_array($exception->category, [
                    CloudflareAIException::CATEGORY_NETWORK,
                    CloudflareAIException::CATEGORY_PROVIDER_UNAVAILABLE,
                    CloudflareAIException::CATEGORY_RATE_LIMIT,
                    CloudflareAIException::CATEGORY_INVALID_RESPONSE,
                ], true);

                if (! $retryable || $attempt === 2) {
                    throw $exception;
                }
            } catch (RuntimeException $exception) {
                $lastError = $exception;

                if ($attempt === 2) {
                    throw $exception;
                }

                $messages[] = ['role' => 'user', 'content' => 'Ta réponse précédente était invalide ('.$exception->getMessage().'). Réessaie en répondant uniquement avec le JSON conforme au schéma.'];
            }
        }

        throw $lastError ?? new RuntimeException('La génération JSON a échoué.');
    }

    /** @return array{0: bool, 1: mixed} [succès, valeur décodée] */
    private function decodeJsonContent(string $content): array
    {
        $content = trim($content);
        $content = preg_replace('/^```(?:json)?\s*/i', '', $content) ?? $content;
        $content = preg_replace('/\s*```$/', '', $content) ?? $content;

        $candidates = [$content];
        $start = min(
            array_filter([
                strpos($content, '{') !== false ? strpos($content, '{') : null,
                strpos($content, '[') !== false ? strpos($content, '[') : null,
            ]) ?: [null]
        );
        $endBrace = strrpos($content, '}');
        $endBracket = strrpos($content, ']');
        $end = max($endBrace !== false ? $endBrace : -1, $endBracket !== false ? $endBracket : -1);
        if ($start !== null && $end >= $start) {
            $candidates[] = substr($content, $start, $end - $start + 1);
        }

        foreach ($candidates as $candidate) {
            $decoded = json_decode($candidate, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return [true, $decoded];
            }
        }

        return [false, null];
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
            'model' => (string) ($options['model'] ?? $this->model),
            'messages' => $messages,
            'stream' => false,
            'temperature' => $options['temperature'] ?? 0.2,
        ];

        if (! empty($options['response_format']) && is_array($options['response_format'])) {
            $payload['response_format'] = $options['response_format'];
        }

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
