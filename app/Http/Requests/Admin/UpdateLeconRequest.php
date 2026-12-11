<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLeconRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titreLecon' => ['sometimes', 'required', 'string', 'max:200'],
            'contenuLecon' => ['nullable', 'string'],
            'ordreLecon' => ['sometimes', 'required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'titreLecon.required' => 'Le titre de la leçon ne peut pas être vide.',
            'ordreLecon.min' => 'L\'ordre de la leçon doit être un entier positif (>= 1).',
        ];
    }
}
