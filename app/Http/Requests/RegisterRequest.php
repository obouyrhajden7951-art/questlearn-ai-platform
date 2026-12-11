<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nomUtilisateur' => ['required', 'string', 'max:100'],
            'prenomUtilisateur' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:utilisateur,email'],
            'motDePasse' => ['required', 'string', 'min:8', 'max:255'],
        ];
    }

    /**
     * Custom messages for validation errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nomUtilisateur.required' => 'Le nom d\'utilisateur est obligatoire.',
            'nomUtilisateur.max' => 'Le nom d\'utilisateur ne doit pas dépasser 100 caractères.',
            'prenomUtilisateur.required' => 'Le prénom d\'utilisateur est obligatoire.',
            'prenomUtilisateur.max' => 'Le prénom d\'utilisateur ne doit pas dépasser 100 caractères.',
            'email.required' => 'L\'adresse email est obligatoire.',
            'email.email' => 'L\'adresse email doit être une adresse valide.',
            'email.max' => 'L\'adresse email ne doit pas dépasser 150 caractères.',
            'email.unique' => 'Cette adresse email est déjà utilisée.',
            'motDePasse.required' => 'Le mot de passe est obligatoire.',
            'motDePasse.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'motDePasse.max' => 'Le mot de passe ne doit pas dépasser 255 caractères.',
        ];
    }
}
