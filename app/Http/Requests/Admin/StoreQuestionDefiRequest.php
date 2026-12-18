<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\QuestionDefi;

class StoreQuestionDefiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'enonceQuestionDefi' => 'required|string',
            'typeQuestionDefi' => 'required|in:' . implode(',', QuestionDefi::TYPES),
            'baremeQuestionDefi' => 'required|numeric|min:0.01',
            'ordreQuestionDefi' => 'required|integer|min:1',
            'criteresCorrection' => 'nullable|array',
            'explicationReponse' => 'nullable|string',
            'notionLiee' => 'nullable|string|max:120',
            'timestampVideoSecondes' => 'nullable|integer|min:0',
            'langageCode' => 'nullable|string|max:40',
            'codeInitial' => 'nullable|string',
            'casTests' => 'nullable|array',
            'options' => 'nullable|array',
            'options.*.texteOptionReponse' => 'required_with:options|string',
            'options.*.estCorrecteOptionReponse' => 'nullable|boolean',
        ];
    }
}
