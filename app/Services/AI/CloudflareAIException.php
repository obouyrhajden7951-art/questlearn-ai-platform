<?php

namespace App\Services\AI;

use App\Exceptions\AIProviderException;

/**
 * Erreur structurée du client Cloudflare Workers AI.
 *
 * La catégorie est destinée au code appelant (journalisation, réponses API) ;
 * le message reste générique et ne contient jamais de secret ni de corps de
 * réponse du fournisseur.
 */
class CloudflareAIException extends AIProviderException
{
    public const CATEGORY_CONFIG_MISSING = 'config_missing';

    public const CATEGORY_BAD_REQUEST = 'bad_request';

    public const CATEGORY_AUTH = 'auth';

    public const CATEGORY_ACCOUNT_OR_MODEL_NOT_FOUND = 'account_or_model_not_found';

    public const CATEGORY_RATE_LIMIT = 'rate_limit';

    public const CATEGORY_PROVIDER_UNAVAILABLE = 'provider_unavailable';

    public const CATEGORY_NETWORK = 'network';

    public const CATEGORY_INVALID_RESPONSE = 'invalid_response';

    public const CATEGORY_INVALID_TOOL_ARGUMENTS = 'invalid_tool_arguments';

    public const CATEGORY_UNKNOWN_TOOL = 'unknown_tool';

    public const CATEGORY_TOOL_LIMIT_EXCEEDED = 'tool_limit_exceeded';

    public function __construct(
        string $message,
        public readonly string $category,
        public readonly ?int $status = null,
    ) {
        parent::__construct($message, $status ?? 503);
    }
}
