<?php

namespace App\Services;

use App\Exceptions\AccountInactiveException;
use App\Exceptions\InvalidCredentialsException;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    /**
     * Register a new student user.
     * Enforces ETUDIANT role and active status (statutUtilisateur = 1).
     * Rejects / ignores any admin role requests from client input.
     *
     * @param array<string, mixed> $attributes
     */
    public function register(array $attributes): Utilisateur
    {
        return Utilisateur::create([
            'nomUtilisateur' => $attributes['nomUtilisateur'],
            'prenomUtilisateur' => $attributes['prenomUtilisateur'],
            'email' => $attributes['email'],
            'motDePasse' => $attributes['motDePasse'], // Hashed automatically by model cast
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);
    }

    /**
     * Authenticate a user with email and password.
     * Verifies credentials, verifies account status, and rejects inactive accounts.
     *
     * @throws InvalidCredentialsException
     * @throws AccountInactiveException
     */
    public function authenticate(string $email, string $password): Utilisateur
    {
        $user = Utilisateur::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->motDePasse)) {
            throw new InvalidCredentialsException('Identifiants invalides.');
        }

        if (! $user->isActive()) {
            throw new AccountInactiveException('Ce compte est inactif ou désactivé.');
        }

        return $user;
    }
}
