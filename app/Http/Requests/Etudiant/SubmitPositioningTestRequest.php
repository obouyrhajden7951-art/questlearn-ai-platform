<?php

namespace App\Http\Requests\Etudiant;

use Illuminate\Foundation\Http\FormRequest;

class SubmitPositioningTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ETUDIANT';
    }

    public function rules(): array
    {
        return [
            'reponses' => ['required', 'array', 'min:1'],
            'reponses.*.idQuestionTest' => ['required', 'integer'],
            'reponses.*.idOptionTest' => ['nullable', 'integer'],
            'reponses.*.contenuReponseTest' => ['nullable', 'string'],
        ];
    }
}
