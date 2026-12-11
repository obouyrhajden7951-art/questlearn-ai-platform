<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class InvalidSalleTypeChapitreException extends UnprocessableEntityHttpException
{
    public function __construct(string $message = "Incohérence entre le type de salle et le chapitre associé.")
    {
        parent::__construct($message);
    }
}
