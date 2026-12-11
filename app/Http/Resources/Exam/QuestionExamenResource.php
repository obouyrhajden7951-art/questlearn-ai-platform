<?php

namespace App\Http\Resources\Exam;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuestionExamenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idQuestionExamen'   => $this->idQuestionExamen,
            'idExamen'           => $this->idExamen,
            'enonceQuestion'     => $this->enonceQuestion,
            'typeQuestion'       => $this->typeQuestion,
            'baremeQuestion'     => (float) $this->baremeQuestion,
            'ordreQuestion'      => $this->ordreQuestion,
            'criteresCorrection' => $this->criteresCorrection,
            'reponseAttendue'    => $this->reponseAttendue,
            'options'            => OptionExamenResource::collection($this->whenLoaded('options')),
        ];
    }
}
