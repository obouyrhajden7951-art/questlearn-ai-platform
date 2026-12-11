<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OptionReponseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idOption' => $this->idOption,
            'idQuestion' => $this->idQuestion,
            'texteOptionReponse' => $this->texteOptionReponse,
            'estCorrecteOptionReponse' => (bool) $this->estCorrecteOptionReponse,
        ];
    }
}
