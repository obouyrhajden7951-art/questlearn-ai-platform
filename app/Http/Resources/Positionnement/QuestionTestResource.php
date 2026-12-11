<?php

namespace App\Http\Resources\Positionnement;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuestionTestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idQuestionTest' => $this->idQuestionTest,
            'idTest' => $this->idTest,
            'enonceQuestionTest' => $this->enonceQuestionTest,
            'typeQuestionTest' => $this->typeQuestionTest,
            'baremeQuestionTest' => (float) $this->baremeQuestionTest,
            'options' => OptionTestResource::collection($this->whenLoaded('options')),
        ];
    }
}
