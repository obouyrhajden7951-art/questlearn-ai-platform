<?php

namespace App\Http\Requests\Etudiant;

use Illuminate\Foundation\Http\FormRequest;

class SubmitExamenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'ETUDIANT';
    }

    public function rules(): array
    {
        return [
            'reponses'                    => 'required|array|min:1',
            'reponses.*.idQuestionExamen' => 'required|integer|distinct|exists:question_examen,idQuestionExamen',
            'reponses.*.idOptionExamen'   => 'nullable|integer|exists:option_examen,idOptionExamen',
            'reponses.*.texteReponse'     => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'reponses.*.idQuestionExamen.distinct' => 'Plusieurs réponses ont été fournies pour une même question.',
        ];
    }
}
