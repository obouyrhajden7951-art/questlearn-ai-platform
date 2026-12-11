<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvalidParcoursForCoursException extends Exception
{
    protected $message = "Le parcours sélectionné n'appartient pas au cours choisi (RG-10).";

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'errors' => [
                'idParcours' => [$this->getMessage()],
            ],
        ], 422);
    }
}
