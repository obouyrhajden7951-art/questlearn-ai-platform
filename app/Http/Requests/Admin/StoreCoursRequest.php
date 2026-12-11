<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreCoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titreCours' => ['required', 'string', 'max:200'],
            'descriptionCours' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'titreCours.required' => 'Le titre du cours est obligatoire.',
            'titreCours.max' => 'Le titre du cours ne doit pas dépasser 200 caractères.',
        ];
    }
}
