<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseNotAccessibleException extends Exception
{
    protected $message = 'Accès refusé : ce cours n\'est pas accessible pour votre groupe ou n\'est pas publié.';

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], 403);
    }
}
