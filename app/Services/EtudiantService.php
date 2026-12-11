<?php

namespace App\Services;

use App\Models\Utilisateur;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EtudiantService
{
    /**
     * Create a new student by an administrator.
     */
    public function createEtudiant(array $data): Utilisateur
    {
        return Utilisateur::create([
            'nomUtilisateur' => $data['nomUtilisateur'],
            'prenomUtilisateur' => $data['prenomUtilisateur'],
            'email' => $data['email'],
            'motDePasse' => $data['motDePasse'], // Model cast automatically hashes
            'role' => Utilisateur::ROLE_ETUDIANT, // Enforces ETUDIANT role
            'statutUtilisateur' => 1, // Active by default
        ]);
    }

    /**
     * Retrieve paginated list of students with optional search and status filtering.
     */
    public function getEtudiants(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Utilisateur::query()
            ->where('role', Utilisateur::ROLE_ETUDIANT)
            ->with(['appartenanceActive.groupe']);

        // Search by nom, prenom or email
        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search): void {
                $q->where('nomUtilisateur', 'like', "%{$search}%")
                    ->orWhere('prenomUtilisateur', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by statutUtilisateur (0 or 1)
        if (isset($filters['statut']) && $filters['statut'] !== '') {
            $statut = filter_var($filters['statut'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($statut !== null) {
                $query->where('statutUtilisateur', $statut ? 1 : 0);
            }
        }

        // Filter by active group membership
        if (! empty($filters['idGroupe'])) {
            $idGroupe = (int) $filters['idGroupe'];
            $query->whereHas('appartenanceActive', fn ($q) => $q->where('idGroupe', $idGroupe));
        }

        return $query->orderBy('idUtilisateur', 'desc')->paginate($perPage);
    }

    /**
     * Retrieve a student with current group and full membership history.
     */
    public function getEtudiantDetails(int $idUtilisateur): Utilisateur
    {
        return Utilisateur::where('role', Utilisateur::ROLE_ETUDIANT)
            ->with([
                'appartenanceActive.groupe.cours',
                'appartenanceActive.groupe.parcours',
                'appartenances.groupe',
            ])
            ->findOrFail($idUtilisateur);
    }

    /**
     * Update a student's basic information.
     */
    public function updateEtudiant(int $idUtilisateur, array $data): Utilisateur
    {
        $etudiant = Utilisateur::where('role', Utilisateur::ROLE_ETUDIANT)->findOrFail($idUtilisateur);

        $etudiant->update([
            'nomUtilisateur' => $data['nomUtilisateur'] ?? $etudiant->nomUtilisateur,
            'prenomUtilisateur' => $data['prenomUtilisateur'] ?? $etudiant->prenomUtilisateur,
            'email' => $data['email'] ?? $etudiant->email,
        ]);

        return $etudiant->fresh(['appartenanceActive.groupe']);
    }

    /**
     * Activate or deactivate a student account.
     */
    public function updateStatut(int $idUtilisateur, bool|int $statut): Utilisateur
    {
        $etudiant = Utilisateur::where('role', Utilisateur::ROLE_ETUDIANT)->findOrFail($idUtilisateur);

        $etudiant->update([
            'statutUtilisateur' => $statut ? 1 : 0,
        ]);

        return $etudiant->fresh();
    }
}
