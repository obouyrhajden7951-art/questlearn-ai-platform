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
            'message' => 'Inscription réussie',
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
     * Demande de réinitialisation de mot de passe.
     * Réponse générique identique que le compte existe ou non (anti-énumération).
     *
     * POST /api/auth/forgot-password
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:150']]);

        try {
            Password::sendResetLink($request->only('email'));
        } catch (Throwable $e) {
            Log::warning('Envoi du lien de réinitialisation échoué', ['message' => $e->getMessage()]);
        }

        return response()->json([
            'message' => 'Si un compte existe pour cet e-mail, un lien de réinitialisation vient d’être envoyé.',
        ], 200);
    }

    /**
     * Réinitialisation effective : nouveau mot de passe + révocation de TOUS les tokens.
     *
     * POST /api/auth/reset-password
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            [
                'email' => $request->input('email'),
                'token' => $request->input('token'),
                'password' => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
            ],
            function ($user, string $password) {
                // La table utilisateur n'a pas de colonne remember_token : ne pas la toucher.
                $user->forceFill(['motDePasse' => $password])->save();

                // Toute session existante est révoquée après un reset.
                $user->tokens()->delete();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json(['message' => 'Mot de passe réinitialisé avec succès. Vous pouvez vous connecter.'], 200);
        }

        return response()->json([
            'message' => 'Le lien de réinitialisation est invalide ou expiré. Demandez un nouveau lien.',
            'statut' => $status,
        ], 422);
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
