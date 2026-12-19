<?php

namespace App\Http\Middleware;

use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * Handle an incoming request.
     * Rejects requests if the authenticated account is not validated/active.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            return response()->json([
                'message' => AuthService::blockedMessageFor($user),
                'statutCompte' => $user->statutCompte,
            ], 403);
        }

        return $next($request);
    }
}
