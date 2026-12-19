<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Defi;

class UpdateDefiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idSalle' => 'sometimes|required|integer|exists:salle_jeu,idSalle',
            'titreDefi' => 'sometimes|required|string|max:200',
            'consigne' => 'sometimes|required|string',
            'typeDefi' => 'sometimes|required|in:' . implode(',', Defi::TYPES),
            'contenuConfiguration' => 'sometimes|required',
            'scoreMinimum' => 'sometimes|required|numeric|between:0,10',
            'niveauDifficulte' => 'sometimes|nullable|string|in:DEBUTANT,INTERMEDIAIRE,AVANCE,EXPERT',
            'dureeIndicativeMinutes' => 'sometimes|nullable|integer|between:1,180',
            'explicationPedagogique' => 'sometimes|nullable|string',
            'objectifsLies' => 'sometimes|nullable|array',
            'ordreDefi' => 'sometimes|integer|min:1',
            'estObligatoire' => 'sometimes|boolean',
            'estCollaboratif' => 'sometimes|boolean',
            'tailleEquipeMax' => 'sometimes|nullable|integer|between:2,10',
            'cleRequiseCode' => 'sometimes|nullable|string|max:64|exists:cle_jeu,codeCle',
        ];
    }
}
