<?php

namespace App\Http\Resources\Etudiant;

use App\Http\Resources\Admin\ObjectifPedagogiqueResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EtudiantChapitreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idChapitre' => $this->idChapitre,
            'idCours' => $this->idCours,
            'titreChapitre' => $this->titreChapitre,
            'descriptionChapitre' => $this->descriptionChapitre,
            'ordreChapitre' => $this->ordreChapitre,
            'nombreLecons' => $this->lecons_count ?? ($this->relationLoaded('lecons') ? $this->lecons->count() : null),
            'objectifsPedagogiques' => ObjectifPedagogiqueResource::collection($this->whenLoaded('objectifsPedagogiques')),
            'lecons' => EtudiantLeconResource::collection($this->whenLoaded('lecons')),
        ];
    }
}
