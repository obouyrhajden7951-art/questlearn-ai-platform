<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ParcoursDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idParcours' => $this->idParcours,
            'idCours' => $this->idCours,
            'nomParcours' => $this->nomParcours,
            'descriptionParcours' => $this->descriptionParcours,
            'statutParcours' => $this->statutParcours,
            'cours' => $this->whenLoaded('cours', function () {
                return [
                    'idCours' => $this->cours->idCours,
                    'titreCours' => $this->cours->titreCours,
                    'descriptionCours' => $this->cours->descriptionCours,
                    'statutCours' => $this->cours->statutCours,
                ];
            }),
            'etapes' => EtapeParcoursResource::collection($this->whenLoaded('etapes')),
        ];
    }
}
