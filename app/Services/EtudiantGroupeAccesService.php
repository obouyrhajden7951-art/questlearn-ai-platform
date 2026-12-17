<?php

namespace App\Services;

use App\Models\AppartenanceGroupe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\Utilisateur;
use Illuminate\Support\Collection;

class EtudiantGroupeAccesService
{
    /** Retourne le groupe principal courant seulement si son état pédagogique est cohérent. */
    public function getGroupeActifCoherent(Utilisateur $etudiant): ?Groupe
    {
        return $this->getGroupesActifsCoherents($etudiant)->first();
    }

    /**
     * Retourne tous les groupes actifs cohérents de l'étudiant (support multi-groupes).
     *
     * @return Collection<int, Groupe>
     */
    public function getGroupesActifsCoherents(Utilisateur $etudiant): Collection
    {
        if (! $etudiant->isEtudiant() || ! $etudiant->isActive()) {
            return collect();
        }

        $appartenances = AppartenanceGroupe::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('statutAppartenanceGroupe', AppartenanceGroupe::STATUT_ACTIF)
            ->with(['groupe.cours', 'groupe.parcours', 'groupe.coursAssocies'])
            ->orderBy('idAppartenance')
            ->get();

        return $appartenances
            ->map(fn (AppartenanceGroupe $a) => $a->groupe)
            ->filter(function (?Groupe $groupe): bool {
                if (! $groupe || ! $groupe->isActif()) {
                    return false;
                }
                $cours = $groupe->cours;
                $parcours = $groupe->parcours;

                return $cours?->isPublie()
                    && $parcours
                    && $parcours->statutParcours !== Parcours::STATUT_BROUILLON
                    && (int) $groupe->idCours === (int) $parcours->idCours;
            })
            ->values();
    }

    /**
     * Retourne tous les IDs de cours publiés auxquels l'étudiant a accès
     * via l'ensemble de ses groupes actifs (cours principal + pivot groupe_cours).
     *
     * @return list<int>
     */
    public function getCoursAutorisesIds(Utilisateur $etudiant): array
    {
        $groupes = $this->getGroupesActifsCoherents($etudiant);
        if ($groupes->isEmpty()) {
            return [];
        }

        $ids = [];
        foreach ($groupes as $groupe) {
            $ids[] = (int) $groupe->idCours;
            foreach ($groupe->coursAssocies as $cours) {
                if ($cours->statutCours === Cours::STATUT_PUBLIE) {
                    $ids[] = (int) $cours->idCours;
                }
            }
        }

        return array_values(array_unique($ids));
    }
}
