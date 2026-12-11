<?php

namespace App\Http\Requests\Etudiant;

use Illuminate\Foundation\Http\FormRequest;

class StartCourseChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        return [
            'idChapitre.required' => 'Un chapitre est requis pour démarrer le tuteur de cours. Sélectionnez un chapitre puis réessayez.',
            'idChapitre.exists' => 'Le chapitre sélectionné n’existe pas.',
        ];
    }

    public function rules(): array
    {
        // Le trigger contr_coherence de conversation_ia impose CHATBOT_COURS => idChapitre NOT NULL :
        // on le transforme en erreur de validation claire (422) plutôt qu'une erreur SQL 45000 (500).
        return [
            'idChapitre' => 'required|integer|exists:chapitre,idChapitre',
            'message' => 'nullable|string|max:2000',
        ];
    }
}
