<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class QuestionOrderConflictException extends UnprocessableEntityHttpException
{
    public function __construct(string $message = "Cet ordre de question est déjà utilisé dans ce défi.")
    {
        parent::__construct($message);
    }
}
