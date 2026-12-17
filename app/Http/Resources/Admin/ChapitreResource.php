<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChapitreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idChapitre' => $this->idChapitre,
            'idCours' => $this->idCours,
            'titreChapitre' => $this->titreChapitre,
            'descriptionChapitre' => $this->descriptionChapitre,
            'ordreChapitre' => $this->ordreChapitre,
            'statutPublication' => $this->statutPublication ?? 'PUBLIE',
            'nombreLecons' => $this->lecons_count ?? ($this->relationLoaded('lecons') ? $this->lecons->count() : null),
            'lecons' => LeconResource::collection($this->whenLoaded('lecons')),
            'objectifsPedagogiques' => ObjectifPedagogiqueResource::collection($this->whenLoaded('objectifsPedagogiques')),
        ];
    }
}
