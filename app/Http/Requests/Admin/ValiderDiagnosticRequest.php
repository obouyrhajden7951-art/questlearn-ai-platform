<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation admin d'un diagnostic de positionnement.
 *
 * Le score et le niveau estimé ne sont jamais acceptés ici : seuls le statut
 * de validation et un commentaire facultatif peuvent être écrits.
 */
class ValiderDiagnosticRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    public function rules(): array
    {
        return [
            'statutValidation' => ['required', 'string', 'in:VALIDE,REVISE'],
            'commentaireAdmin' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'statutValidation.required' => 'Le statut de validation est obligatoire (VALIDE ou REVISE).',
            'statutValidation.in' => 'Le statut de validation doit être VALIDE ou REVISE.',
            'commentaireAdmin.max' => 'Le commentaire ne peut pas dépasser 2000 caractères.',
        ];
    }
}
