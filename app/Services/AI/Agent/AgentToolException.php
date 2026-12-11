<?php

namespace App\Services\AI\Agent;

use RuntimeException;

/**
 * Échec d'exécution d'un outil de l'Agent (arguments, permissions, ressource).
 * La catégorie est destinée au modèle (renvoyée en résultat d'outil) et aux
 * journaux ; le message ne doit jamais contenir de secret.
 */
class AgentToolException extends RuntimeException
{
    public const CATEGORY_INVALID_ARGUMENTS = 'invalid_arguments';

    public const CATEGORY_NOT_FOUND = 'not_found';

    public const CATEGORY_FORBIDDEN = 'forbidden';

    public const CATEGORY_INTERNAL = 'internal';

    public function __construct(
        string $message,
        public readonly string $category,
        public readonly ?string $toolName = null,
    ) {
        parent::__construct($message);
    }
}
