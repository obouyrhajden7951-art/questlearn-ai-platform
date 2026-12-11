<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreIndiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'contenuIndice' => 'required|string',
            'ordreIndice' => 'required|integer|in:1,2,3',
        ];
    }
}
