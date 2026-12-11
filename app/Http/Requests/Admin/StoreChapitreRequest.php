<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreChapitreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titreChapitre' => ['required', 'string', 'max:200'],
            'descriptionChapitre' => ['nullable', 'string'],
            'ordreChapitre' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'titreChapitre.required' => 'Le titre du chapitre est obligatoire.',
            'ordreChapitre.required' => 'L\'ordre du chapitre est obligatoire.',
            'ordreChapitre.min' => 'L\'ordre du chapitre doit être un entier positif (>= 1).',
        ];
    }
}
