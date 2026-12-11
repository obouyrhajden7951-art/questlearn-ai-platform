<?php

namespace App\Http\Resources\Etudiant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DifficulteEtudiantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idDifficulte' => $this->idDifficulte,
            'idUtilisateur' => $this->idUtilisateur,
            'idNotion' => $this->idNotion,
            'nomNotion' => $this->notion?->nomNotion,
            'descriptionDifficulteEtudiant' => $this->descriptionDifficulteEtudiant,
            'niveauDifficulte' => $this->niveauDifficulte,
            'nombreOccurrences' => $this->nombreOccurrences,
            'statutDifficulteEtudiant' => $this->statutDifficulteEtudiant,
            'datePremiereDetection' => $this->datePremiereDetection,
            'dateDerniereDetection' => $this->dateDerniereDetection,
        ];
    }
}
