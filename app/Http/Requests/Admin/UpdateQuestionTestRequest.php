<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateQuestionTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    public function rules(): array
    {
        return [
            'enonceQuestionTest' => ['sometimes', 'string'],
            'typeQuestionTest' => ['sometimes', 'in:QCM,TEXTE,AUTRE'],
            'baremeQuestionTest' => ['sometimes', 'numeric', 'min:0.1'],
            'options' => ['nullable', 'array'],
            'options.*.idOptionTest' => ['nullable', 'integer'],
            'options.*.texteOptionTest' => ['required_with:options', 'string'],
            'options.*.estCorrecteOptionTest' => ['required_with:options', 'boolean'],
        ];
    }
}
