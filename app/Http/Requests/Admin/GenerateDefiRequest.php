<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class GenerateDefiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idSalle' => ['required', 'integer', 'exists:salle_jeu,idSalle'],
            'idLecon' => ['sometimes', 'integer', 'exists:lecon,idLecon'],
            // QCM is the only generated format with a fully defined answer schema.
            'typeDefi' => ['required', 'in:QCM'],
            'difficulte' => ['sometimes', 'in:FACILE,MOYENNE,DIFFICILE'],
            'nombreQuestions' => ['sometimes', 'integer', 'between:1,10'],
        ];
    }
}
