<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Utilisateur;
use App\Services\Statistics\HistoriqueActiviteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Connexion Google (OAuth 2.0 authorization code flow).
 *
 * Flux : GET /api/auth/google/redirect → consentement Google → GET /api/auth/google/callback
 * → échange code↔token côté serveur → profil vérifié via userinfo → compte existant connecté
 * ou créé en ETUDIANT actif (mot de passe aléatoire inutilisable, connexion Google seule)
 * → redirection vers le frontend avec le token Sanctum en FRAGMENT (#token=…) :
 * il n'est donc jamais envoyé à un serveur dans une URL de requête et ne transite
 * ni dans les logs HTTP ni dans l'historique du navigateur au-delà de la page callback.
 *
 * Si GOOGLE_CLIENT_ID/SECRET ne sont pas configurés, les deux endpoints redirigent
 * vers la page callback du frontend avec #error=google_not_configured (aucun raw JSON).
 */
class GoogleAuthController extends Controller
{
    public function __construct(
        private readonly HistoriqueActiviteService $historiqueService
    ) {
    }

    public function redirect(Request $request): RedirectResponse
    {
        // Le frontend transmet son origine (page de retour OAuth). Elle est validée
        // strictement (origine configurée FRONTEND_URL, ou hôte local hors production)
        // puis mémorisée avec le state : le callback la réutilise sans jamais faire
        // confiance à un paramètre reçu au retour de Google.
        $returnUrl = $this->validatedReturnUrl($request->query('return_url'));

        if (! $this->isConfigured()) {
            return $this->redirectError('google_not_configured', $returnUrl);
        }

        $state = Str::random(32);
        Cache::put($this->stateKey($state), ['return_url' => $returnUrl], now()->addMinutes(10));

        $query = http_build_query([
            'client_id' => (string) config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->query('error')) {
            return $this->redirectError('google_refusee');
        }

        if (! $this->isConfigured()) {
            return $this->redirectError('google_not_configured');
        }

        $state = (string) $request->query('state', '');
        $storedState = $state !== '' ? Cache::pull($this->stateKey($state)) : null;
        if (! $storedState) {
            return $this->redirectError('state_invalide');
        }

        $returnUrl = is_array($storedState) && is_string($storedState['return_url'] ?? null)
            ? $storedState['return_url']
            : null;

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return $this->redirectError('code_manquant', $returnUrl);
        }

        try {
            $tokenResponse = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => (string) config('services.google.client_id'),
                'client_secret' => (string) config('services.google.client_secret'),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ]);
        } catch (Throwable $e) {
            Log::warning('Échange de code Google échoué', ['message' => $e->getMessage()]);

            return $this->redirectError('echange_token', $returnUrl);
        }

        if (! $tokenResponse->successful() || ! ($tokenResponse->json('access_token'))) {
            Log::warning('Google token endpoint en erreur', ['status' => $tokenResponse->status()]);

            return $this->redirectError('echange_token', $returnUrl);
        }

        try {
            $profileResponse = Http::withToken((string) $tokenResponse->json('access_token'))
                ->timeout(15)
                ->get('https://openidconnect.googleapis.com/v1/userinfo');
        } catch (Throwable $e) {
            Log::warning('Récupération du profil Google échouée', ['message' => $e->getMessage()]);

            return $this->redirectError('profil_indisponible', $returnUrl);
        }

        if (! $profileResponse->successful()) {
            return $this->redirectError('profil_indisponible', $returnUrl);
        }

        $profile = $profileResponse->json();
        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $emailVerified = ($profile['email_verified'] ?? false) === true;

        if ($email === '' || ! $emailVerified) {
            return $this->redirectError('email_non_verifie', $returnUrl);
        }

        $user = Utilisateur::where('email', $email)->first();

        if ($user && ! $user->isActive()) {
            return $this->redirectError('compte_desactive', $returnUrl);
        }

        if (! $user) {
            $user = Utilisateur::create([
                'nomUtilisateur' => (string) ($profile['family_name'] ?? 'Google'),
                'prenomUtilisateur' => (string) ($profile['given_name'] ?? 'Utilisateur'),
                'email' => $email,
                // Mot de passe aléatoire inutilisable : connexion Google uniquement.
                'motDePasse' => Str::random(40),
                'role' => Utilisateur::ROLE_ETUDIANT,
                'statutUtilisateur' => 1,
            ]);
        }

        $token = $user->createToken('questlearn_google_auth')->plainTextToken;

        if ($user->isEtudiant()) {
            try {
                $this->historiqueService->connexionEtudiant($user->idUtilisateur, $user->email);
            } catch (Throwable $e) {
                Log::warning('Historique de connexion Google non enregistré', ['message' => $e->getMessage()]);
            }
        }

        return redirect()->away(($returnUrl ?? $this->frontendCallbackUrl()).'#token='.urlencode($token));
    }

    private function isConfigured(): bool
    {
        return ! empty(config('services.google.client_id')) && ! empty(config('services.google.client_secret'));
    }

    private function redirectUri(): string
    {
        $configured = (string) (config('services.google.redirect_uri') ?? '');

        return $configured !== '' ? $configured : url('/api/auth/google/callback');
    }

    private function frontendUrl(): string
    {
        return rtrim((string) (config('app.frontend_url') ?: env('FRONTEND_URL', env('APP_URL', 'http://localhost:5173'))), '/');
    }

    private function redirectError(string $code, ?string $returnUrl = null): RedirectResponse
    {
        return redirect()->away(($returnUrl ?? $this->frontendCallbackUrl()).'#error='.urlencode($code));
    }

    private function frontendCallbackUrl(): string
    {
        return $this->frontendUrl().'/auth/google/callback';
    }

    /**
     * Valide l'URL de retour transmise par le frontend : chemin exact
     * /auth/google/callback, et origine soit égale à FRONTEND_URL configuré,
     * soit un hôte local (localhost/127.0.0.1/::1) hors environnement production.
     * Toute autre valeur est ignorée (retour par défaut sur FRONTEND_URL).
     */
    private function validatedReturnUrl(mixed $candidate): ?string
    {
        if (! is_string($candidate) || trim($candidate) === '') {
            return null;
        }

        $parts = parse_url(trim($candidate));
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        if (rtrim((string) ($parts['path'] ?? ''), '/') !== '/auth/google/callback') {
            return null;
        }

        $host = (string) $parts['host'];
        $port = isset($parts['port']) ? ':'.(int) $parts['port'] : '';
        $displayHost = str_contains($host, ':') && ! str_starts_with($host, '[') ? '['.$host.']' : $host;
        $origin = $scheme.'://'.$displayHost.$port;

        $isConfiguredOrigin = $origin === $this->originOf($this->frontendUrl());
        $corsOrigins = array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', '')))));
        $isCorsOrigin = in_array($origin, $corsOrigins, true);
        $isLocalDevOrigin = ! app()->environment('production')
            && in_array(strtolower(trim($host, '[]')), ['localhost', '127.0.0.1', '::1'], true);

        if (! $isConfiguredOrigin && ! $isLocalDevOrigin && ! $isCorsOrigin) {
            return null;
        }

        return $origin.'/auth/google/callback';
    }

    private function originOf(string $url): string
    {
        $parts = parse_url($url);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return $url;
        }

        $host = (string) $parts['host'];
        $displayHost = str_contains($host, ':') && ! str_starts_with($host, '[') ? '['.$host.']' : $host;

        return strtolower((string) $parts['scheme']).'://'.$displayHost.(isset($parts['port']) ? ':'.(int) $parts['port'] : '');
    }

    private function stateKey(string $state): string
    {
        return 'google_oauth_state:'.$state;
    }
}
