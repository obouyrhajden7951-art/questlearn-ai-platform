<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreEtapeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idSalle' => 'required|integer|exists:salle_jeu,idSalle',
            'ordreEtapeParcours' => 'required|integer|min:1',
        ];
    }
}
