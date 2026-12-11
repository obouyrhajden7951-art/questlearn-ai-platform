<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ObjectifPedagogiqueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idObjectif' => $this->idObjectif,
            'idChapitre' => $this->idChapitre,
            'libelle' => $this->libelle,
            'descriptionObjectifPedagogique' => $this->descriptionObjectifPedagogique,
        ];
    }
}
