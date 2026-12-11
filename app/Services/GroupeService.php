<?php

namespace App\Services;

use App\Exceptions\ActiveMembershipConflictException;
use App\Exceptions\InactiveGroupException;
use App\Exceptions\InvalidParcoursForCoursException;
use App\Exceptions\InvalidStudentRoleException;
use App\Models\AppartenanceGroupe;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\Utilisateur;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GroupeService
{
    /**
     * Create a new group.
     * Validates that idParcours belongs to idCours (RG-10).
     */
    public function createGroupe(array $data): Groupe
    {
        $parcours = Parcours::findOrFail($data['idParcours']);

        if ((int) $parcours->idCours !== (int) $data['idCours']) {
            throw new InvalidParcoursForCoursException();
        }

        return Groupe::create([
            'idCours' => $data['idCours'],
            'idParcours' => $data['idParcours'],
            'nomGroupe' => $data['nomGroupe'],
            'descriptionGroupe' => $data['descriptionGroupe'] ?? null,
            'statutGroupe' => $data['statutGroupe'] ?? Groupe::STATUT_ACTIF,
        ]);
    }

    /**
     * List all groups with cours, parcours, and active students count.
     */
    public function getGroupes(): Collection
    {
        return Groupe::with(['cours', 'parcours'])
            ->withCount('etudiantsActifs')
            ->orderBy('idGroupe', 'desc')
            ->get();
    }

    /**
     * Get single group details with active students and relations.
     */
    public function getGroupeDetails(int $idGroupe): Groupe
    {
        return Groupe::with([
            'cours',
            'parcours',
            'etudiantsActifs',
            'appartenances.utilisateur',
        ])
            ->withCount('etudiantsActifs')
            ->findOrFail($idGroupe);
    }

    /**
     * Update an existing group.
     */
    public function updateGroupe(int $idGroupe, array $data): Groupe
    {
        $groupe = Groupe::findOrFail($idGroupe);

        $idCours = $data['idCours'] ?? $groupe->idCours;
        $idParcours = $data['idParcours'] ?? $groupe->idParcours;

        if (isset($data['idCours']) || isset($data['idParcours'])) {
            $parcours = Parcours::findOrFail($idParcours);
            if ((int) $parcours->idCours !== (int) $idCours) {
                throw new InvalidParcoursForCoursException();
            }
        }

        $groupe->update([
            'idCours' => $idCours,
            'idParcours' => $idParcours,
            'nomGroupe' => $data['nomGroupe'] ?? $groupe->nomGroupe,
            'descriptionGroupe' => array_key_exists('descriptionGroupe', $data) ? $data['descriptionGroupe'] : $groupe->descriptionGroupe,
            'statutGroupe' => $data['statutGroupe'] ?? $groupe->statutGroupe,
        ]);

        return $groupe->fresh(['cours', 'parcours'])->loadCount('etudiantsActifs');
    }

    /**
     * Assign a student to a group in a transaction.
     * Enforces that the user is an ETUDIANT, the group is ACTIF,
     * and the student does NOT already have an active membership.
     */
    public function affecterEtudiant(int $idGroupe, int $idUtilisateur): AppartenanceGroupe
    {
        return DB::transaction(function () use ($idGroupe, $idUtilisateur): AppartenanceGroupe {
            $utilisateur = Utilisateur::whereKey($idUtilisateur)->lockForUpdate()->firstOrFail();

            if (! $utilisateur->isEtudiant()) {
                throw new InvalidStudentRoleException();
            }

            $groupe = Groupe::findOrFail($idGroupe);

            if (! $groupe->isActif()) {
                throw new InactiveGroupException();
            }

            $activeMembership = AppartenanceGroupe::where('idUtilisateur', $idUtilisateur)
                ->where('statutAppartenanceGroupe', AppartenanceGroupe::STATUT_ACTIF)
                ->first();

            if ($activeMembership) {
                throw new ActiveMembershipConflictException(
                    "L'étudiant possède déjà une appartenance active au groupe #{$activeMembership->idGroupe}."
                );
            }

            return AppartenanceGroupe::create([
                'idUtilisateur' => $idUtilisateur,
                'idGroupe' => $idGroupe,
                'dateDebutAppartenanceGroupe' => Carbon::now(),
                'dateFinAppartenanceGroupe' => null,
                'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
            ]);
        });
    }

    /**
     * Remove a student from a group without deleting history.
     * Updates membership to TERMINE and sets dateFinAppartenanceGroupe.
     */
    public function retirerEtudiant(int $idGroupe, int $idUtilisateur): AppartenanceGroupe
    {
        return DB::transaction(function () use ($idGroupe, $idUtilisateur): AppartenanceGroupe {
            $utilisateur = Utilisateur::whereKey($idUtilisateur)->lockForUpdate()->firstOrFail();

            if (! $utilisateur->isEtudiant()) {
                throw new InvalidStudentRoleException();
            }

            $membership = AppartenanceGroupe::where('idGroupe', $idGroupe)
                ->where('idUtilisateur', $idUtilisateur)
                ->where('statutAppartenanceGroupe', AppartenanceGroupe::STATUT_ACTIF)
                ->lockForUpdate()
                ->firstOrFail();

            $dateDebut = Carbon::parse($membership->dateDebutAppartenanceGroupe);
            $dateFin = Carbon::now()->startOfSecond();

            // Respect MySQL constraint: dateFin > dateDebut
            if ($dateFin <= $dateDebut) {
                $dateFin = $dateDebut->copy()->startOfSecond()->addSecond();
            }

            $membership->update([
                'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_TERMINE,
                'dateFinAppartenanceGroupe' => $dateFin,
            ]);

            return $membership->fresh();
        });
    }

    /**
     * Change a student's group in a secure atomic transaction:
     * 1. Terminate current active membership (if any).
     * 2. Create new active membership in target group.
     * 3. Preserve full history.
     */
    public function changerGroupe(int $idUtilisateur, int $nouveauIdGroupe): AppartenanceGroupe
    {
        return DB::transaction(function () use ($idUtilisateur, $nouveauIdGroupe): AppartenanceGroupe {
            $utilisateur = Utilisateur::whereKey($idUtilisateur)->lockForUpdate()->firstOrFail();

            if (! $utilisateur->isEtudiant()) {
                throw new InvalidStudentRoleException();
            }

            $nouveauGroupe = Groupe::findOrFail($nouveauIdGroupe);

            if (! $nouveauGroupe->isActif()) {
                throw new InactiveGroupException();
            }

            // Terminate previous active membership if exists
            $currentMembership = AppartenanceGroupe::where('idUtilisateur', $idUtilisateur)
                ->where('statutAppartenanceGroupe', AppartenanceGroupe::STATUT_ACTIF)
                ->first();

            if ($currentMembership) {
                if ((int) $currentMembership->idGroupe === (int) $nouveauIdGroupe) {
                    return $currentMembership; // Already in this group
                }

                $dateDebut = Carbon::parse($currentMembership->dateDebutAppartenanceGroupe);
                $dateFin = Carbon::now()->startOfSecond();

                if ($dateFin <= $dateDebut) {
                    $dateFin = $dateDebut->copy()->startOfSecond()->addSecond();
                }

                $currentMembership->update([
                    'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_TERMINE,
                    'dateFinAppartenanceGroupe' => $dateFin,
                ]);
            }

            return AppartenanceGroupe::create([
                'idUtilisateur' => $idUtilisateur,
                'idGroupe' => $nouveauIdGroupe,
                'dateDebutAppartenanceGroupe' => Carbon::now(),
                'dateFinAppartenanceGroupe' => null,
                'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
            ]);
        });
    }
}
