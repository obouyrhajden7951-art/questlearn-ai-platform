<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AffecterEtudiantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idUtilisateur' => ['required', 'integer', 'exists:utilisateur,idUtilisateur'],
            'autoriserMultiGroupes' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'idUtilisateur.required' => 'L\'identifiant de l\'étudiant est obligatoire.',
            'idUtilisateur.exists' => 'L\'étudiant sélectionné n\'existe pas.',
        ];
    }
}
