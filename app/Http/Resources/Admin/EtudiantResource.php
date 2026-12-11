<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EtudiantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $currentMembership = $this->relationLoaded('appartenanceActive')
            ? $this->appartenanceActive
            : ($this->relationLoaded('appartenances')
                ? $this->appartenances->firstWhere('statutAppartenanceGroupe', 'ACTIF')
                : null);

        $currentGroupe = $currentMembership?->groupe;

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
                'dateDebut' => $currentMembership?->dateDebutAppartenanceGroupe?->toISOString(),
            ] : null,
            'historiqueAppartenances' => $this->when(
                $this->relationLoaded('appartenances'),
                fn () => AppartenanceResource::collection($this->appartenances)
            ),
        ];
    }
}
