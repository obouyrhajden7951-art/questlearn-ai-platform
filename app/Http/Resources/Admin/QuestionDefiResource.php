<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuestionDefiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idQuestion' => $this->idQuestion,
            'idDefi' => $this->idDefi,
            'enonceQuestionDefi' => $this->enonceQuestionDefi,
            'typeQuestionDefi' => $this->typeQuestionDefi,
            'baremeQuestionDefi' => (float) $this->baremeQuestionDefi,
            'ordreQuestionDefi' => $this->ordreQuestionDefi,
            'criteresCorrection' => $this->criteresCorrection,
            'explicationReponse' => $this->explicationReponse,
            'timestampVideoSecondes' => $this->timestampVideoSecondes,
            'langageCode' => $this->langageCode,
            'codeInitial' => $this->codeInitial,
            'casTests' => $this->casTests,
            'options' => OptionReponseResource::collection($this->whenLoaded('options')),
        ];
    }
}
