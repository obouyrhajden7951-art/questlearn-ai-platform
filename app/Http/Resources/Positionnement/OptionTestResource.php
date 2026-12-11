<?php

namespace App\Http\Resources\Positionnement;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OptionTestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idOptionTest' => $this->idOptionTest,
            'idQuestionTest' => $this->idQuestionTest,
            'texteOptionTest' => $this->texteOptionTest,
            // Anti-triche : exposé uniquement à l'administrateur
            'estCorrecteOptionTest' => $this->when(
                $request->user()?->role === 'ADMIN',
                (bool) $this->estCorrecteOptionTest
            ),
        ];
    }
}
