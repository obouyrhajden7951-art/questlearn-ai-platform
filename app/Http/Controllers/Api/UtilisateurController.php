<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UtilisateurResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UtilisateurController extends Controller
{
    /**
     * Get current authenticated user profile.
     *
     * GET /api/auth/me or GET /api/utilisateur/me
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UtilisateurResource($request->user()),
        ], 200);
    }
}
