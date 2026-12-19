<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateChapitreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titreChapitre' => ['sometimes', 'required', 'string', 'max:200'],
            'descriptionChapitre' => ['nullable', 'string'],
            'ordreChapitre' => ['sometimes', 'required', 'integer', 'min:1'],
            'statutPublication' => ['sometimes', 'string', 'in:BROUILLON,PUBLIE'],
        ];
    }

    public function messages(): array
    {
        return [
            'titreChapitre.required' => 'Le titre du chapitre ne peut pas être vide.',
            'ordreChapitre.min' => 'L\'ordre du chapitre doit être un entier positif (>= 1).',
        ];
    }
}
