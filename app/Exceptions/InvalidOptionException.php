<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class InvalidOptionException extends UnprocessableEntityHttpException
{
    public function __construct(string $message = "L'option sélectionnée n'appartient pas à la question indiquée.")
    {
        parent::__construct($message);
    }
}
