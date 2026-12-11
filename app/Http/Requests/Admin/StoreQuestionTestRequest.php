<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuestionTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    public function rules(): array
    {
        return [
            'enonceQuestionTest' => ['required', 'string'],
            'typeQuestionTest' => ['required', 'in:QCM,TEXTE,AUTRE'],
            'baremeQuestionTest' => ['required', 'numeric', 'min:0.1'],
            'options' => ['nullable', 'array'],
            'options.*.texteOptionTest' => ['required_with:options', 'string'],
            'options.*.estCorrecteOptionTest' => ['required_with:options', 'boolean'],
        ];
    }
}
