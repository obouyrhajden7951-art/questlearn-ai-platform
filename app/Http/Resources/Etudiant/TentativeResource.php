<?php

namespace App\Http\Resources\Etudiant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TentativeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idTentative' => $this->idTentative,
            'idUtilisateur' => $this->idUtilisateur,
            'idDefi' => $this->idDefi,
            'dateDebutTentative' => $this->dateDebutTentative,
            'dateFinTentative' => $this->dateFinTentative,
            'pointsTotal' => $this->when($this->isTerminee(), (float) $this->pointsTotal),
            'nbEssais' => (int) $this->nbEssais,
            'scoreTentative' => $this->when($this->isTerminee(), (float) $this->scoreTentative),
            'statutTentative' => $this->statutTentative,
            'etoilesObtenues' => $this->when($this->isTerminee(), fn () => \App\Models\Tentative::etoilesPourScore((float) $this->scoreTentative)),
            'defi' => $this->whenLoaded('defi', function () {
                return [
                    'idDefi' => $this->defi->idDefi,
                    'titreDefi' => $this->defi->titreDefi,
                    'consigne' => $this->defi->consigne,
                    'typeDefi' => $this->defi->typeDefi,
                    'scoreMinimum' => (float) $this->defi->scoreMinimum,
                    'explicationPedagogique' => $this->when($this->isTerminee(), $this->defi->explicationPedagogique),
                    'salle' => $this->defi->salle ? [
                        'idSalle' => $this->defi->salle->idSalle,
                        'nomSalle' => $this->defi->salle->nomSalle,
                    ] : null,
                ];
            }),
            'reponses' => ReponseEtudiantResource::collection($this->whenLoaded('reponses')),
        ];
    }
}
