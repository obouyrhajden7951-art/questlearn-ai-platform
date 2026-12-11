<?php

namespace App\Http\Resources\Exam;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentExamenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idExamen'          => $this->idExamen,
            'titreExamen'       => $this->titreExamen,
            'descriptionExamen' => $this->descriptionExamen,
            'dureeMinutes'      => $this->dureeMinutes,
            'baremeTotal'       => (float) $this->baremeTotal,
            'dateDebut'         => $this->dateDebut?->toIso8601String(),
            'dateFin'           => $this->dateFin?->toIso8601String(),
            'estDisponible'     => $this->estDisponible(),
            'questions'         => StudentQuestionResource::collection($this->whenLoaded('questions')),
            'totalQuestions'    => $this->questions()->count(),
        ];
    }
}
