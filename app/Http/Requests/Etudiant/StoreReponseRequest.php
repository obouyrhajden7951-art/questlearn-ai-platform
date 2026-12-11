<?php

namespace App\Http\Requests\Etudiant;

use Illuminate\Foundation\Http\FormRequest;

class StoreReponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idQuestion' => 'required|integer|exists:question_defi,idQuestion',
            'idOption' => 'nullable|integer|exists:option_reponse,idOption',
            'contenuReponseEtudiant' => 'nullable|string|max:10000',
        ];
    }
}
