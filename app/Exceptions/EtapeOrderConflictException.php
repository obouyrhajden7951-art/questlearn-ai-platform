<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class EtapeOrderConflictException extends UnprocessableEntityHttpException
{
    public function __construct(string $message = "Cet ordre d'étape est déjà attribué dans ce parcours.")
    {
        parent::__construct($message);
    }
}
