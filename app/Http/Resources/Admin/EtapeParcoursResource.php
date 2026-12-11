<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EtapeParcoursResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idEtape' => $this->idEtape,
            'idParcours' => $this->idParcours,
            'idSalle' => $this->idSalle,
            'ordreEtapeParcours' => $this->ordreEtapeParcours,
            'salle' => new SalleJeuResource($this->whenLoaded('salle')),
        ];
    }
}
