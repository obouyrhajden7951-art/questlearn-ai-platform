<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateQuestionExamenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'ADMIN';
    }

    public function rules(): array
    {
        return [
            'enonceQuestion'     => 'sometimes|string',
            'typeQuestion'       => 'sometimes|in:QCM,TEXTE,CODE,AUTRE',
            'baremeQuestion'     => 'sometimes|numeric|min:0.25',
            'ordreQuestion'      => 'nullable|integer|min:1',
            'criteresCorrection' => 'nullable|string',
            'reponseAttendue'    => 'nullable|string',
            'options'            => 'nullable|array',
            'options.*.idOptionExamen' => 'nullable|integer',
            'options.*.texteOption'    => 'required_with:options|string',
            'options.*.estCorrecte'    => 'required_with:options|boolean',
            'options.*.ordreOption'    => 'nullable|integer',
        ];
    }
}
