<?php

namespace App\Http\Requests\Etudiant;

use Illuminate\Foundation\Http\FormRequest;

class StartCourseChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idChapitre' => 'nullable|integer|exists:chapitre,idChapitre',
            'message' => 'nullable|string|max:2000',
        ];
    }
}
