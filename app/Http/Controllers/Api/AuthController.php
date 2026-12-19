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
use Illuminate\Support\Facades\Password;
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

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:150'],
        ]);

        $status = Password::sendResetLink(['email' => mb_strtolower(trim($validated['email']))]);
        if ($status === Password::RESET_THROTTLED) {
            return response()->json(['message' => 'Veuillez patienter avant de demander un autre lien.'], 429);
        }

        return response()->json([
            'message' => 'Si un compte existe pour cet e-mail, un lien de réinitialisation vient d’être envoyé.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'password_confirmation' => ['required', 'string', 'min:12'],
        ]);

        $status = Password::reset(
            [
                'email' => mb_strtolower(trim($validated['email'])),
                'token' => $validated['token'],
                'password' => $validated['password'],
                'password_confirmation' => $validated['password_confirmation'],
            ],
            function ($user, string $password): void {
                $user->forceFill(['motDePasse' => $password])->save();
                $user->tokens()->delete();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json(['message' => 'Le lien de réinitialisation est invalide ou expiré.'], 422);
        }

        return response()->json(['message' => 'Mot de passe réinitialisé avec succès.']);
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
