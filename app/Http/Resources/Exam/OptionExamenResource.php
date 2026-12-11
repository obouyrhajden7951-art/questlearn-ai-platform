<?php

namespace App\Http\Resources\Exam;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OptionExamenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isAdmin = $request->user()?->role === 'ADMIN';

        return [
            'idOptionExamen'   => $this->idOptionExamen,
            'idQuestionExamen' => $this->idQuestionExamen,
            'texteOption'      => $this->texteOption,
            'ordreOption'      => $this->ordreOption,
            'estCorrecte'      => $this->when($isAdmin, (bool) $this->estCorrecte),
        ];
    }
}
