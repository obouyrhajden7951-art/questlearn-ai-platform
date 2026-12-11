<?php

namespace App\Http\Resources\Positionnement;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReponseTestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idReponseTest' => $this->idReponseTest,
            'idResultat' => $this->idResultat,
            'idQuestionTest' => $this->idQuestionTest,
            'idOptionTest' => $this->idOptionTest,
            'contenuReponseTest' => $this->contenuReponseTest,
            'estCorrecteReponseTest' => $this->estCorrecteReponseTest !== null ? (bool) $this->estCorrecteReponseTest : null,
            'question' => new QuestionTestResource($this->whenLoaded('question')),
            'option' => new OptionTestResource($this->whenLoaded('option')),
        ];
    }
}
