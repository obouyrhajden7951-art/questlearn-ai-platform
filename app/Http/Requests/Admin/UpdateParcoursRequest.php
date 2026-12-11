<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Parcours;

class UpdateParcoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nomParcours' => 'sometimes|required|string|max:150',
            'descriptionParcours' => 'nullable|string',
            'statutParcours' => 'sometimes|required|in:' . implode(',', [Parcours::STATUT_BROUILLON, Parcours::STATUT_ACTIF, Parcours::STATUT_TERMINE]),
        ];
    }
}
