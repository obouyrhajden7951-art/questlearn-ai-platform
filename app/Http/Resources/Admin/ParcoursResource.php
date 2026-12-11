<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ParcoursResource extends JsonResource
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
                ];
            }),
            'nombreEtapes' => $this->etapes_count ?? $this->whenLoaded('etapes', fn() => $this->etapes->count()),
        ];
    }
}
