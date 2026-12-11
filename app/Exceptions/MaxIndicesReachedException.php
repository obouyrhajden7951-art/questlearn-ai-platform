<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class MaxIndicesReachedException extends UnprocessableEntityHttpException
{
    public function __construct(string $message = "Un défi ne peut pas comporter plus de 3 indices.")
    {
        parent::__construct($message);
    }
}
