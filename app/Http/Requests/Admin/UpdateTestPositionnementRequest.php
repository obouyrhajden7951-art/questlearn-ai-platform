<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTestPositionnementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    public function rules(): array
    {
        return [
            'idGroupe' => ['sometimes', 'integer', 'exists:groupe,idGroupe'],
            'idCours' => ['sometimes', 'integer', 'exists:cours,idCours'],
            'titreTestPositionnement' => ['sometimes', 'string', 'max:200'],
            'descriptionTestPositionnement' => ['nullable', 'string'],
            'dureeMinutes' => ['sometimes', 'integer', 'min:1'],
            'statutTestPositionnement' => ['sometimes', 'string', 'in:BROUILLON,PUBLIE,DESACTIVE'],
        ];
    }
}
