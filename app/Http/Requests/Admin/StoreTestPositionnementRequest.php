<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreTestPositionnementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    public function rules(): array
    {
        return [
            'idGroupe' => ['required', 'integer', 'exists:groupe,idGroupe'],
            'idCours' => ['required', 'integer', 'exists:cours,idCours'],
            'titreTestPositionnement' => ['required', 'string', 'max:200'],
            'descriptionTestPositionnement' => ['nullable', 'string'],
            'dureeMinutes' => ['required', 'integer', 'min:1'],
            'statutTestPositionnement' => ['sometimes', 'string', 'in:BROUILLON,PUBLIE,DESACTIVE'],
        ];
    }
}
