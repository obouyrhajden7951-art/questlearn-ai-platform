<?php

namespace App\Http\Resources\Positionnement;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TestPositionnementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idTest' => $this->idTest,
            'idGroupe' => $this->idGroupe,
            'idCours' => $this->idCours,
            'titreTestPositionnement' => $this->titreTestPositionnement,
            'descriptionTestPositionnement' => $this->descriptionTestPositionnement,
            'dureeMinutes' => (int) $this->dureeMinutes,
            'statutTestPositionnement' => $this->statutTestPositionnement ?? \App\Models\TestPositionnement::STATUT_PUBLIE,
            'dateCreationTestPositionnement' => $this->dateCreationTestPositionnement?->toIso8601String(),
            'baremeTotal' => (float) $this->baremeTotal(),
            'nombreQuestions' => $this->whenLoaded('questions', fn () => $this->questions->count()),
            'groupe' => $this->whenLoaded('groupe', function () {
                return [
                    'idGroupe' => $this->groupe->idGroupe,
                    'nomGroupe' => $this->groupe->nomGroupe,
                ];
            }),
            'cours' => $this->whenLoaded('cours', function () {
                return [
                    'idCours' => $this->cours->idCours,
                    'titreCours' => $this->cours->titreCours,
                ];
            }),
            'questions' => QuestionTestResource::collection($this->whenLoaded('questions')),
        ];
    }
}
