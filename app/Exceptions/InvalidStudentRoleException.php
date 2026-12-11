<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvalidStudentRoleException extends Exception
{
    protected $message = "L'utilisateur sélectionné n'a pas le rôle ETUDIANT.";

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'errors' => [
                'idUtilisateur' => [$this->getMessage()],
            ],
        ], 422);
    }
}
