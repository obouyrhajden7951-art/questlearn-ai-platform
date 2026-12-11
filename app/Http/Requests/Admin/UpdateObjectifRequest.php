<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateObjectifRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'libelle' => ['sometimes', 'required', 'string', 'max:250'],
            'descriptionObjectifPedagogique' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'libelle.required' => 'Le libellé de l\'objectif pédagogique ne peut pas être vide.',
            'libelle.max' => 'Le libellé ne doit pas dépasser 250 caractères.',
        ];
    }
}
