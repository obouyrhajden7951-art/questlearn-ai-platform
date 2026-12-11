<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InactiveGroupException extends Exception
{
    protected $message = "Le groupe sélectionné n'est pas actif.";

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'errors' => [
                'idGroupe' => [$this->getMessage()],
            ],
        ], 422);
    }
}
