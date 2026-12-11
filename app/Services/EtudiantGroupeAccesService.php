<?php

namespace App\Services;

use App\Models\AppartenanceGroupe;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\Utilisateur;

class EtudiantGroupeAccesService
{
    /** Retourne le groupe courant seulement si son état pédagogique est cohérent. */
    public function getGroupeActifCoherent(Utilisateur $etudiant): ?Groupe
    {
        if (! $etudiant->isEtudiant() || ! $etudiant->isActive()) {
            return null;
        }

        $appartenance = AppartenanceGroupe::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('statutAppartenanceGroupe', AppartenanceGroupe::STATUT_ACTIF)
            ->with(['groupe.cours', 'groupe.parcours'])
            ->first();

        $groupe = $appartenance?->groupe;
        $cours = $groupe?->cours;
        $parcours = $groupe?->parcours;

        if (! $groupe?->isActif()
            || ! $cours?->isPublie()
            || ! $parcours
            || $parcours->statutParcours === Parcours::STATUT_BROUILLON
            || (int) $groupe->idCours !== (int) $parcours->idCours) {
            return null;
        }

        return $groupe;
    }
}
