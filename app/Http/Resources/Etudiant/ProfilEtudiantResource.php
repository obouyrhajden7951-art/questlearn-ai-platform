<?php

namespace App\Http\Resources\Etudiant;

use App\Models\Parcours;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfilEtudiantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $currentGroupe = $this->appartenanceActive?->groupe;
        if (! $currentGroupe?->isActif()
            || ! $currentGroupe->cours?->isPublie()
            || ! $currentGroupe->parcours
            || $currentGroupe->parcours->statutParcours === Parcours::STATUT_BROUILLON
            || (int) $currentGroupe->idCours !== (int) $currentGroupe->parcours->idCours) {
            $currentGroupe = null;
        }

        return [
            'idUtilisateur' => $this->idUtilisateur,
            'nomUtilisateur' => $this->nomUtilisateur,
            'prenomUtilisateur' => $this->prenomUtilisateur,
            'email' => $this->email,
            'role' => $this->role,
            'statutUtilisateur' => (bool) $this->statutUtilisateur,
            'dateCreationUtilisateur' => $this->dateCreationUtilisateur?->toISOString(),
            'groupeActuel' => $currentGroupe ? [
                'idGroupe' => $currentGroupe->idGroupe,
                'nomGroupe' => $currentGroupe->nomGroupe,
                'statutGroupe' => $currentGroupe->statutGroupe,
            ] : null,
        ];
    }
}
