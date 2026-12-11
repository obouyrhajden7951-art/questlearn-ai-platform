<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Defi;

class StoreDefiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idSalle' => 'required|integer|exists:salle_jeu,idSalle',
            'titreDefi' => 'required|string|max:200',
            'consigne' => 'required|string',
            'typeDefi' => 'required|in:' . implode(',', Defi::TYPES),
            'contenuConfiguration' => 'required',
            'scoreMinimum' => 'nullable|numeric|between:0,10',
            'idAnalyse' => 'nullable|integer|exists:analyse_ia,idAnalyse',
        ];
    }
}
