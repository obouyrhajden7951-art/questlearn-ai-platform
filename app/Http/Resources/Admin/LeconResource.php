<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeconResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idLecon' => $this->idLecon,
            'idChapitre' => $this->idChapitre,
            'titreLecon' => $this->titreLecon,
            'contenuLecon' => $this->contenuLecon,
            'ordreLecon' => $this->ordreLecon,
            'statutPublication' => $this->statutPublication ?? 'PUBLIE',
            'dureeEstimeeMinutes' => $this->dureeEstimeeMinutes ?? 15,
            'pagesLecon' => $this->pagesLecon,
            'blocsInteractifs' => $this->blocsInteractifs,
            'nombreRessources' => $this->ressources_count ?? ($this->relationLoaded('ressources') ? $this->ressources->count() : null),
            'ressources' => RessourceResource::collection($this->whenLoaded('ressources')),
            'chapitre' => $this->when($this->relationLoaded('chapitre') && $this->chapitre, fn () => [
                'idChapitre' => $this->chapitre->idChapitre,
                'titreChapitre' => $this->chapitre->titreChapitre,
                'cours' => $this->chapitre->relationLoaded('cours') && $this->chapitre->cours ? [
                    'idCours' => $this->chapitre->cours->idCours,
                    'titreCours' => $this->chapitre->cours->titreCours,
                ] : null,
            ]),
        ];
    }
}
