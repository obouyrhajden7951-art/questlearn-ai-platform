<?php

namespace App\Http\Resources\Etudiant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EtudiantRessourceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idRessource' => $this->idRessource,
            'idLecon' => $this->idLecon,
            'titreRessource' => $this->titreRessource,
            'typeRessource' => $this->typeRessource,
            'descriptionRessource' => $this->descriptionRessource,
            'urlExterne' => $this->urlExterne,
            'telechargementUrl' => url("/api/etudiant/ressources/{$this->idRessource}/fichier"),
        ];
    }
}
