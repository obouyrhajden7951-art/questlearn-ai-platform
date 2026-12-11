<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class SalleAlreadyInParcoursException extends UnprocessableEntityHttpException
{
    public function __construct(string $message = "Cette salle de jeu est déjà présente dans ce parcours.")
    {
        parent::__construct($message);
    }
}
