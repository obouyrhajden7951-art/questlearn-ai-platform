<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActiveMembershipConflictException extends Exception
{
    protected $message = "L'étudiant possède déjà une appartenance active à un groupe.";

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], 409);
    }
}
