<?php

namespace App\Http\Resources\Exam;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentQuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idQuestionExamen' => $this->idQuestionExamen,
            'enonceQuestion'   => $this->enonceQuestion,
            'typeQuestion'     => $this->typeQuestion,
            'baremeQuestion'   => (float) $this->baremeQuestion,
            'ordreQuestion'    => $this->ordreQuestion,
            'options'          => OptionExamenResource::collection($this->whenLoaded('options')),
        ];
    }
}
