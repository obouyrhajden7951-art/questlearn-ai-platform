<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CoursResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idCours' => $this->idCours,
            'titreCours' => $this->titreCours,
            'descriptionCours' => $this->descriptionCours,
            'statutCours' => $this->statutCours,
            // URL d'affichage authentifiée (le chemin privé n'est jamais exposé)
            'imageCouvertureUrl' => $this->hasImageCouverture()
                ? url("/api/cours/{$this->idCours}/image-couverture")
                : null,
            'dateCreationCours' => $this->dateCreationCours?->toISOString(),
            'createur' => $this->when($this->relationLoaded('createur') && $this->createur, fn () => [
                'idUtilisateur' => $this->createur->idUtilisateur,
                'nomUtilisateur' => $this->createur->nomUtilisateur,
                'prenomUtilisateur' => $this->createur->prenomUtilisateur,
                'email' => $this->createur->email,
            ]),
            'nombreChapitres' => $this->chapitres_count ?? ($this->relationLoaded('chapitres') ? $this->chapitres->count() : 0),
        ];
    }
}
