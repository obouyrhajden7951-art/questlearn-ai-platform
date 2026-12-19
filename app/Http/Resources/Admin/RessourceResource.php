<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RessourceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idRessource' => $this->idRessource,
            'idLecon' => $this->idLecon,
            'idChapitre' => $this->idChapitre,
            'titreRessource' => $this->titreRessource,
            'typeRessource' => $this->typeRessource,
            'descriptionRessource' => $this->descriptionRessource,
            'urlExterne' => $this->urlExterne,
            'dateAjout' => $this->dateAjout?->toISOString(),

            'telechargementUrl' => $this->cheminFichier
                ? url("/api/admin/ressources/{$this->idRessource}/fichier")
                : null,
        ];
    }
}
