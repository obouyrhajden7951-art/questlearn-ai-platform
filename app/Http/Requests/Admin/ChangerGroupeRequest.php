<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ChangerGroupeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idGroupe' => ['required', 'integer', 'exists:groupe,idGroupe'],
        ];
    }

    public function messages(): array
    {
        return [
            'idGroupe.required' => 'Le nouveau groupe est obligatoire.',
            'idGroupe.exists' => 'Le groupe de destination n\'existe pas.',
        ];
    }
}
