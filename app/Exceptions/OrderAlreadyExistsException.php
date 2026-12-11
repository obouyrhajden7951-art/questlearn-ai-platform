<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderAlreadyExistsException extends Exception
{
    protected $message = 'Un élément avec cet ordre existe déjà dans ce contexte.';

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'errors' => [
                'ordre' => [$this->getMessage()],
            ],
        ], 422);
    }
}
