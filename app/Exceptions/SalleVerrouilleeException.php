<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class SalleVerrouilleeException extends AccessDeniedHttpException
{
    public function __construct(string $message = "Cette salle est actuellement verrouillée. Vous devez compléter les étapes précédentes pour y accéder.")
    {
        parent::__construct($message);
    }
}
