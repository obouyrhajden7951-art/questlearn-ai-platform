<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreGroupeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idCours' => ['required', 'integer', 'exists:cours,idCours'],
            'idParcours' => ['required', 'integer', 'exists:parcours,idParcours'],
            'nomGroupe' => ['required', 'string', 'max:100'],
            'descriptionGroupe' => ['nullable', 'string'],
            'idCoursMultiples' => ['sometimes', 'array'],
            'idCoursMultiples.*' => ['integer', 'exists:cours,idCours'],
        ];
    }

    public function messages(): array
    {
        return [
            'idCours.required' => 'Le cours associé est obligatoire.',
            'idCours.exists' => 'Le cours sélectionné n\'existe pas.',
            'idParcours.required' => 'Le parcours associé est obligatoire.',
            'idParcours.exists' => 'Le parcours sélectionné n\'existe pas.',
            'nomGroupe.required' => 'Le nom du groupe est obligatoire.',
            'nomGroupe.max' => 'Le nom du groupe ne doit pas dépasser 100 caractères.',
        ];
    }
}
