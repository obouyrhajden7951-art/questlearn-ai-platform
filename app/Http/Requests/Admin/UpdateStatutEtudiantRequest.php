<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStatutEtudiantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'statutUtilisateur' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'statutUtilisateur.required' => 'Le statut utilisateur est obligatoire.',
            'statutUtilisateur.boolean' => 'Le statut utilisateur doit valoir 0 ou 1 (actif/inactif).',
        ];
    }
}
