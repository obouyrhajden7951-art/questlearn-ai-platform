<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DefiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idDefi' => $this->idDefi,
            'idSalle' => $this->idSalle,
            'idUtilisateurValidateur' => $this->idUtilisateurValidateur,
            'idAnalyse' => $this->idAnalyse,
            'titreDefi' => $this->titreDefi,
            'consigne' => $this->consigne,
            'typeDefi' => $this->typeDefi,
            'contenuConfiguration' => $this->contenuConfiguration,
            'scoreMinimum' => (float) $this->scoreMinimum,
            'niveauDifficulte' => $this->niveauDifficulte ?? 'INTERMEDIAIRE',
            'dureeIndicativeMinutes' => (int) ($this->dureeIndicativeMinutes ?? 10),
            'explicationPedagogique' => $this->explicationPedagogique,
            'objectifsLies' => $this->objectifsLies ?? [],
            'versionDefi' => (int) ($this->versionDefi ?? 1),
            'sourceGeneration' => $this->sourceGeneration ?? 'MANUEL',
            'statutValidation' => $this->statutValidation,
            'dateGeneration' => $this->dateGeneration,
            'dateValidation' => $this->dateValidation,
            'dateRetrait' => $this->dateRetrait,
            'estRetire' => $this->isRetire(),
            'ordreDefi' => (int) ($this->ordreDefi ?? 1),
            'estObligatoire' => (bool) ($this->estObligatoire ?? true),
            'estCollaboratif' => (bool) ($this->estCollaboratif ?? false),
            'tailleEquipeMax' => $this->tailleEquipeMax,
            'cleRequiseCode' => $this->cleRequiseCode,
            'salle' => $this->whenLoaded('salle', function () {
                return [
                    'idSalle' => $this->salle->idSalle,
                    'nomSalle' => $this->salle->nomSalle,
                    'typeSalle' => $this->salle->typeSalle,
                ];
            }),
            'validateur' => $this->whenLoaded('validateur', function () {
                return [
                    'idUtilisateur' => $this->validateur->idUtilisateur,
                    'nomComplet' => "{$this->validateur->prenomUtilisateur} {$this->validateur->nomUtilisateur}",
                ];
            }),
            'questions' => QuestionDefiResource::collection($this->whenLoaded('questions')),
            'indices' => IndiceResource::collection($this->whenLoaded('indices')),
        ];
    }
}
