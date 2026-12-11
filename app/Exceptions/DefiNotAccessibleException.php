<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class DefiNotAccessibleException extends AccessDeniedHttpException
{
    public function __construct(string $message = "Ce défi n'est pas accessible ou n'a pas encore été validé.")
    {
        parent::__construct($message);
    }
}
