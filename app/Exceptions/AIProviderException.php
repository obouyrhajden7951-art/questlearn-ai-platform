<?php

namespace App\Exceptions;

use Exception;

class AIProviderException extends Exception
{
    public function __construct(string $message = "Le service d'assistance IA est temporairement indisponible ou non configuré.", int $code = 503)
    {
        parent::__construct($message, $code);
    }
}
