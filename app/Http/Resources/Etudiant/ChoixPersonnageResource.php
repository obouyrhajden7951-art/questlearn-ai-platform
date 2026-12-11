<?php

namespace App\Http\Resources\Etudiant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChoixPersonnageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idChoix' => $this->idChoix,
            'idUtilisateur' => $this->idUtilisateur,
            'idPersonnage' => $this->idPersonnage,
            'dateChoix' => $this->dateChoix,
            'personnage' => $this->whenLoaded('personnage', function () {
                return [
                    'idPersonnage' => $this->personnage->idPersonnage,
                    'nomPersonnageIA' => $this->personnage->nomPersonnageIA,
                    'typePersonnage' => $this->personnage->typePersonnage,
                    'descriptionPersonnageIA' => $this->personnage->descriptionPersonnageIA,
                    'imageUrl' => $this->personnage->image_url,
                    'modele3dUrl' => $this->personnage->modele3d_url,
                    'animationIdleUrl' => $this->personnage->animation_idle_url,
                    'animationMarcheUrl' => $this->personnage->animation_marche_url,
                ];
            }),
        ];
    }
}
