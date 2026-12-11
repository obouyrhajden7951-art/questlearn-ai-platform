<?php

namespace App\Http\Resources\Exam;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminExamenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idExamen'           => $this->idExamen,
            'idCours'            => $this->idCours,
            'idGroupe'           => $this->idGroupe,
            'idAdministrateur'   => $this->idAdministrateur,
            'titreExamen'        => $this->titreExamen,
            'descriptionExamen'  => $this->descriptionExamen,
            'dureeMinutes'       => $this->dureeMinutes,
            'baremeTotal'        => (float) $this->baremeTotal,
            'statutExamen'       => $this->statutExamen,
            'dateDebut'          => $this->dateDebut?->toIso8601String(),
            'dateFin'            => $this->dateFin?->toIso8601String(),
            'dateCreationExamen' => $this->dateCreationExamen?->toIso8601String(),
            'cours'              => $this->whenLoaded('cours', fn () => [
                'idCours'    => $this->cours->idCours,
                'titreCours' => $this->cours->titreCours,
            ]),
            'groupe'             => $this->whenLoaded('groupe', fn () => $this->groupe ? [
                'idGroupe'  => $this->groupe->idGroupe,
                'nomGroupe' => $this->groupe->nomGroupe,
            ] : null),
            'questions'          => QuestionExamenResource::collection($this->whenLoaded('questions')),
            'totalQuestions'     => $this->questions_count ?? $this->questions()->count(),
            'totalSoumissions'   => $this->soumissions_count ?? $this->soumissions()->count(),
        ];
    }
}
