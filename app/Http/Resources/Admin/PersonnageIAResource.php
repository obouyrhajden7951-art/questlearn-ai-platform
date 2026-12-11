<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PersonnageIAResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idPersonnage' => $this->idPersonnage,
            'nomPersonnageIA' => $this->nomPersonnageIA,
            'typePersonnage' => $this->typePersonnage,
            'descriptionPersonnageIA' => $this->descriptionPersonnageIA,
            'imagePersonnage' => $this->imagePersonnage,
            'imageUrl' => $this->image_url,
            'modele3d' => $this->modele3d,
            'modele3dUrl' => $this->modele3d_url,
            'animationIdle' => $this->animationIdle,
            'animationIdleUrl' => $this->animation_idle_url,
            'animationMarche' => $this->animationMarche,
            'animationMarcheUrl' => $this->animation_marche_url,
            'choixEtudiantsCount' => $this->choix_etudiants_count ?? null,
        ];
    }
}
