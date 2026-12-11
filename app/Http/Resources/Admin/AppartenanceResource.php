<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppartenanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idAppartenance' => $this->idAppartenance,
            'idUtilisateur' => $this->idUtilisateur,
            'idGroupe' => $this->idGroupe,
            'dateDebutAppartenanceGroupe' => $this->dateDebutAppartenanceGroupe?->toISOString(),
            'dateFinAppartenanceGroupe' => $this->dateFinAppartenanceGroupe?->toISOString(),
            'statutAppartenanceGroupe' => $this->statutAppartenanceGroupe,
            'groupe' => $this->when($this->relationLoaded('groupe') && $this->groupe, fn () => [
                'idGroupe' => $this->groupe->idGroupe,
                'nomGroupe' => $this->groupe->nomGroupe,
                'statutGroupe' => $this->groupe->statutGroupe,
            ]),
            'etudiant' => $this->when($this->relationLoaded('utilisateur') && $this->utilisateur, fn () => [
                'idUtilisateur' => $this->utilisateur->idUtilisateur,
                'nomUtilisateur' => $this->utilisateur->nomUtilisateur,
                'prenomUtilisateur' => $this->utilisateur->prenomUtilisateur,
                'email' => $this->utilisateur->email,
            ]),
        ];
    }
}
