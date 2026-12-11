<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class DefiAlreadyExistsException extends UnprocessableEntityHttpException
{
    public function __construct(string $message = "Un défi existe déjà pour cette salle de jeu (contrainte d'unicité).")
    {
        parent::__construct($message);
    }
}
