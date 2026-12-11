<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ParcoursNotAccessibleException extends AccessDeniedHttpException
{
    public function __construct(string $message = "Aucun parcours actif n'est associé à votre groupe actuel.")
    {
        parent::__construct($message);
    }
}
