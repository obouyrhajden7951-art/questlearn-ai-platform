<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titreCours' => ['sometimes', 'required', 'string', 'max:200'],
            'descriptionCours' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'titreCours.required' => 'Le titre du cours ne peut pas être vide.',
            'titreCours.max' => 'Le titre du cours ne doit pas dépasser 200 caractères.',
        ];
    }
}
