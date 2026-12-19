<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGroupeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nomGroupe' => ['sometimes', 'required', 'string', 'max:100'],
            'descriptionGroupe' => ['nullable', 'string'],
            'statutGroupe' => ['sometimes', 'required', 'in:ACTIF,INACTIF,ARCHIVE'],
            'idCours' => ['sometimes', 'required', 'integer', 'exists:cours,idCours'],
            'idParcours' => ['sometimes', 'required', 'integer', 'exists:parcours,idParcours'],
            'idCoursMultiples' => ['sometimes', 'array'],
            'idCoursMultiples.*' => ['integer', 'exists:cours,idCours'],
        ];
    }

    public function messages(): array
    {
        return [
            'nomGroupe.required' => 'Le nom du groupe ne peut pas être vide.',
            'statutGroupe.in' => 'Le statut du groupe doit être ACTIF ou INACTIF.',
            'idCours.exists' => 'Le cours sélectionné n\'existe pas.',
            'idParcours.exists' => 'Le parcours sélectionné n\'existe pas.',
        ];
    }
}
