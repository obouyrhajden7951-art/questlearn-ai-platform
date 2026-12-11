<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEtudiantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $idUtilisateur = $this->route('id') ?? $this->route('etudiant');

        return [
            'nomUtilisateur' => ['sometimes', 'required', 'string', 'max:100'],
            'prenomUtilisateur' => ['sometimes', 'required', 'string', 'max:100'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('utilisateur', 'email')->ignore($idUtilisateur, 'idUtilisateur'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nomUtilisateur.required' => 'Le nom d\'utilisateur ne peut pas être vide.',
            'prenomUtilisateur.required' => 'Le prénom d\'utilisateur ne peut pas être vide.',
            'email.required' => 'L\'adresse email ne peut pas être vide.',
            'email.email' => 'L\'adresse email doit être valide.',
            'email.unique' => 'Cette adresse email est déjà attribuée à un autre utilisateur.',
        ];
    }
}
