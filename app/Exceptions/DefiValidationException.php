<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class DefiValidationException extends UnprocessableEntityHttpException
{
    public function __construct(string $message = "Le défi ne respecte pas les critères de validation.")
    {
        parent::__construct($message);
    }
}
