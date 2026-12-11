<?php

namespace App\Http\Resources\Etudiant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EtudiantCoursResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idCours' => $this->idCours,
            'titreCours' => $this->titreCours,
            'descriptionCours' => $this->descriptionCours,
            'imageCouvertureUrl' => $this->hasImageCouverture()
                ? url("/api/cours/{$this->idCours}/image-couverture")
                : null,
            'nombreChapitres' => $this->chapitres_count ?? ($this->relationLoaded('chapitres') ? $this->chapitres->count() : 0),
            'chapitres' => EtudiantChapitreResource::collection($this->whenLoaded('chapitres')),
        ];
    }
}
