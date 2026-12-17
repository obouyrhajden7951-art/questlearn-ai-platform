<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UtilisateurResource;
use App\Services\AuthService;
use App\Services\Statistics\HistoriqueActiviteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly HistoriqueActiviteService $historiqueService
    ) {
    }

    /**
     * Register a new student account.
     *
     * POST /api/auth/register
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->authService->register($request->validated());

        return response()->json([
            'message' => 'Inscription enregistrée. Votre compte est en attente de validation par un administrateur.',
            'user' => new UtilisateurResource($user),
        ], 201);
    }

    /**
     * Authenticate a user and issue a Sanctum token.
     *
     * POST /api/auth/login
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->authService->authenticate(
            $request->validated('email'),
            $request->validated('motDePasse'),
        );

        $token = $user->createToken('questlearn_auth_token')->plainTextToken;

        // Trace la connexion étudiante dans l'historique visible par l'admin.
        // Un échec d'écriture ne doit jamais bloquer une connexion légitime.
        if ($user->isEtudiant()) {
            try {
                $this->historiqueService->connexionEtudiant($user->idUtilisateur, $user->email);
            } catch (Throwable $e) {
                Log::warning('Historique de connexion non enregistré', ['message' => $e->getMessage()]);
            }
        }

        return response()->json([
            'message' => 'Connexion réussie',
            'token' => $token,
            'user' => new UtilisateurResource($user),
        ], 200);
    }

    /**
     * Revoke the current authenticated user's token.
     *
     * POST /api/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Déconnexion réussie',
        ], 200);
    }
}
