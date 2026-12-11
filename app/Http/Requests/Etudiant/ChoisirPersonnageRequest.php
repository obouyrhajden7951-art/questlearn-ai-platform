<?php

namespace App\Http\Requests\Etudiant;

use Illuminate\Foundation\Http\FormRequest;

class ChoisirPersonnageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idPersonnage' => 'required|integer|exists:personnage_ia,idPersonnage',
        ];
    }
}
