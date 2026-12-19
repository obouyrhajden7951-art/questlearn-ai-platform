<?php

namespace App\Http\Resources\Etudiant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EtudiantLeconResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idLecon' => $this->idLecon,
            'idChapitre' => $this->idChapitre,
            'titreLecon' => $this->titreLecon,
            'contenuLecon' => $this->contenuLecon,
            'ordreLecon' => $this->ordreLecon,
            'dureeEstimeeMinutes' => $this->dureeEstimeeMinutes ?? 15,
            'pagesLecon' => $this->pagesLecon,
            'blocsInteractifs' => $this->blocsInteractifs,
            'chapitre' => $this->whenLoaded('chapitre', fn () => [
                'idChapitre' => $this->chapitre->idChapitre,
                'titreChapitre' => $this->chapitre->titreChapitre,
                'idCours' => $this->chapitre->idCours,
                'cours' => $this->chapitre->relationLoaded('cours') && $this->chapitre->cours ? [
                    'idCours' => $this->chapitre->cours->idCours,
                    'titreCours' => $this->chapitre->cours->titreCours,
                ] : null,
            ]),
            'ressources' => EtudiantRessourceResource::collection($this->whenLoaded('ressources')),
        ];
    }
}
