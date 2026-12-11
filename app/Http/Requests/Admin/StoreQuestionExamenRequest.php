<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuestionExamenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'ADMIN';
    }

    public function rules(): array
    {
        return [
            'enonceQuestion'     => 'required|string',
            'typeQuestion'       => 'required|in:QCM,TEXTE,CODE,AUTRE',
            'baremeQuestion'     => 'required|numeric|min:0.25',
            'ordreQuestion'      => 'nullable|integer|min:1',
            'criteresCorrection' => 'nullable|string',
            'reponseAttendue'    => 'nullable|string',
            'options'            => 'required_if:typeQuestion,QCM|array',
            'options.*.texteOption' => 'required_with:options|string',
            'options.*.estCorrecte' => 'required_with:options|boolean',
            'options.*.ordreOption' => 'nullable|integer',
        ];
    }
}
