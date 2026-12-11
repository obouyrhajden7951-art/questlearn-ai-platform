<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CharacterAlreadyChosenException extends ConflictHttpException
{
    public function __construct(string $message = "Action interdite (RG-59) : le choix du personnage IA est définitif.")
    {
        parent::__construct($message);
    }
}
