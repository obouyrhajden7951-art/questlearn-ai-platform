<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Defi;

class UpdateDefiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titreDefi' => 'sometimes|required|string|max:200',
            'consigne' => 'sometimes|required|string',
            'typeDefi' => 'sometimes|required|in:' . implode(',', Defi::TYPES),
            'contenuConfiguration' => 'sometimes|required',
            'scoreMinimum' => 'sometimes|required|numeric|between:0,10',
        ];
    }
}
