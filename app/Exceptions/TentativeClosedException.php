<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class TentativeClosedException extends UnprocessableEntityHttpException
{
    public function __construct(string $message = "Cette tentative est déjà clôturée. Aucune action supplémentaire n'est permise.")
    {
        parent::__construct($message);
    }
}
