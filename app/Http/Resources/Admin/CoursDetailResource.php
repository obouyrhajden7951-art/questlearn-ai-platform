<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CoursDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idCours' => $this->idCours,
            'titreCours' => $this->titreCours,
            'descriptionCours' => $this->descriptionCours,
            'statutCours' => $this->statutCours,
            'imageCouvertureUrl' => $this->hasImageCouverture()
                ? url("/api/cours/{$this->idCours}/image-couverture")
                : null,
            'dateCreationCours' => $this->dateCreationCours?->toISOString(),
            'createur' => [
                'idUtilisateur' => $this->createur?->idUtilisateur,
                'nomUtilisateur' => $this->createur?->nomUtilisateur,
                'prenomUtilisateur' => $this->createur?->prenomUtilisateur,
                'email' => $this->createur?->email,
            ],
            'nombreChapitres' => $this->chapitres_count ?? $this->chapitres->count(),
            'nombreLecons' => $this->nombreLecons ?? 0,
            'nombreRessources' => $this->nombreRessources ?? 0,
            'chapitres' => ChapitreResource::collection($this->whenLoaded('chapitres')),
        ];
    }
}
