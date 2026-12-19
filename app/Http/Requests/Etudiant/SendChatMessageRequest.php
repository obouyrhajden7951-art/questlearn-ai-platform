<?php

namespace App\Http\Requests\Etudiant;

use Illuminate\Foundation\Http\FormRequest;

class SendChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => 'required|string|min:1|max:2000',
            'idDefi' => 'nullable|integer|exists:defi,idDefi',
            'niveauIndice' => 'nullable|integer|between:0,3',
        ];
    }
}
