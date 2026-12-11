<?php

namespace App\Http\Resources\Etudiant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaitriseNotionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idMaitrise' => $this->idMaitrise,
            'idUtilisateur' => $this->idUtilisateur,
            'idNotion' => $this->idNotion,
            'nomNotion' => $this->notion?->nomNotion,
            'niveauMaitrise' => $this->niveauMaitrise,
            'scoreMoyen' => (float) $this->scoreMoyen,
            'dateMiseAJour' => $this->dateMiseAJour,
        ];
    }
}
