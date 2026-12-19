<?php

namespace App\Services;

use App\Exceptions\AccountInactiveException;
use App\Exceptions\InvalidCredentialsException;
use App\Models\NotificationUtilisateur;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    /**
     * Register a new student user with EN_ATTENTE status.
     * Enforces ETUDIANT role and inactive status until admin validation.
     *
     * @param array<string, mixed> $attributes
     */
    public function register(array $attributes): Utilisateur
    {
        return DB::transaction(function () use ($attributes): Utilisateur {
            $user = Utilisateur::create([
                'nomUtilisateur' => trim((string) $attributes['nomUtilisateur']),
                'prenomUtilisateur' => trim((string) $attributes['prenomUtilisateur']),
                'email' => mb_strtolower(trim((string) $attributes['email'])),
                'telephone' => isset($attributes['telephone']) ? trim((string) $attributes['telephone']) ?: null : null,
                'niveauEtude' => isset($attributes['niveauEtude']) ? trim((string) $attributes['niveauEtude']) ?: null : null,
                'etablissement' => isset($attributes['etablissement']) ? trim((string) $attributes['etablissement']) ?: null : null,
                'motDePasse' => $attributes['motDePasse'],
                'role' => Utilisateur::ROLE_ETUDIANT,
                'statutUtilisateur' => 0,
                'statutCompte' => Utilisateur::STATUT_EN_ATTENTE,
            ]);

            // Notifier tous les administrateurs actifs de la nouvelle demande d'inscription.
            $admins = Utilisateur::where('role', Utilisateur::ROLE_ADMIN)
                ->where('statutUtilisateur', 1)
                ->get(['idUtilisateur']);

            foreach ($admins as $admin) {
                NotificationUtilisateur::create([
                    'idUtilisateurDestinataire' => $admin->idUtilisateur,
                    'typeNotification' => NotificationUtilisateur::TYPE_NOUVELLE_INSCRIPTION,
                    'titre' => 'Nouvelle demande d\'inscription',
                    'message' => "{$user->prenomUtilisateur} {$user->nomUtilisateur} ({$user->email}) a soumis une demande d'inscription.",
                    'donneesJson' => [
                        'idUtilisateur' => $user->idUtilisateur,
                        'email' => $user->email,
                        'statutCompte' => $user->statutCompte,
                    ],
                    'estLue' => false,
                    'dateCreation' => now(),
                ]);
            }

            return $user;
        });
    }

    /**
     * Authenticate a user with email and password.
     *
     * @throws InvalidCredentialsException
     * @throws AccountInactiveException
     */
    public function authenticate(string $email, string $password): Utilisateur
    {
        $user = Utilisateur::where('email', mb_strtolower(trim($email)))->first();

        if (! $user || ! Hash::check($password, $user->motDePasse)) {
            throw new InvalidCredentialsException('Identifiants invalides.');
        }

        if (! $user->isActive()) {
            throw new AccountInactiveException(self::blockedMessageFor($user));
        }

        return $user;
    }

    public static function blockedMessageFor(Utilisateur $user): string
    {
        return match ($user->statutCompte) {
            Utilisateur::STATUT_EN_ATTENTE => 'Votre compte est en attente de validation par un administrateur.',
            Utilisateur::STATUT_REFUSE => $user->motifDecision
                ? "Votre demande d'inscription a été refusée : {$user->motifDecision}"
                : "Votre demande d'inscription a été refusée.",
            Utilisateur::STATUT_SUSPENDU => $user->dateDecisionStatut !== null
                ? ($user->motifDecision
                    ? "Ce compte est suspendu : {$user->motifDecision}"
                    : 'Ce compte est suspendu. Contactez un administrateur.')
                : 'Ce compte est inactif ou désactivé.',
            default => 'Ce compte est inactif ou désactivé.',
        };
    }
}
