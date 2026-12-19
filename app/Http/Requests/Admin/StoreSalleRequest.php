<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\SalleJeu;

class StoreSalleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nomSalle' => 'required|string|max:150',
            'descriptionSalleJeu' => 'nullable|string',
            'ordreSalleJeu' => 'required|integer|min:1',
            'typeSalle' => 'required|in:' . implode(',', [SalleJeu::TYPE_NIVEAU, SalleJeu::TYPE_TEST_FINAL]),
            'idChapitre' => 'nullable|integer|exists:chapitre,idChapitre',
            'scoreMinimumSalle' => 'nullable|numeric|min:0|max:10',
            'nbActivitesObligatoires' => 'nullable|integer|min:1',
            'activitesIndispensablesJson' => 'nullable|array',
            'activitesIndispensablesJson.*' => 'integer|exists:defi,idDefi',
            'deblocageSequentielDefis' => 'nullable|boolean',
            'cleRequiseCode' => 'nullable|string|max:64|exists:cle_jeu,codeCle',
            'image3d' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'scene3d' => 'nullable|file|max:51200',
        ];
    }
}
