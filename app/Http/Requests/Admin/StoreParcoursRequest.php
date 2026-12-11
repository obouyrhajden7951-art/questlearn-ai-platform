<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Parcours;

class StoreParcoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idCours' => 'required|integer|exists:cours,idCours',
            'nomParcours' => 'required|string|max:150',
            'descriptionParcours' => 'nullable|string',
            'statutParcours' => 'nullable|in:' . implode(',', [Parcours::STATUT_BROUILLON, Parcours::STATUT_ACTIF, Parcours::STATUT_TERMINE]),
        ];
    }
}
