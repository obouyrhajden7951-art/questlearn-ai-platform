<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PositionnementRequiredException extends Exception
{
    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage() ?: 'Le test de positionnement obligatoire doit être terminé avant ce cours.',
            'positionnement_requis' => true,
        ], 423);
    }
}
