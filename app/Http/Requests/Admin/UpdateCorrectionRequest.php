<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCorrectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'ADMIN';
    }

    public function rules(): array
    {
        return [
            'commentaireEnseignant'   => 'nullable|string',
            'scoreTotal'              => 'nullable|numeric|min:0',
            'reponses'                => 'nullable|array',
            'reponses.*.idReponseExamen' => 'required_with:reponses|integer|exists:reponse_examen,idReponseExamen',
            'reponses.*.scoreObtenu'     => 'required_with:reponses|numeric|min:0',
            'reponses.*.commentaireEnseignant' => 'nullable|string',
        ];
    }
}
