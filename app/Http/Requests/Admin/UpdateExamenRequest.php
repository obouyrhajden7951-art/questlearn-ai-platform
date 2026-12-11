<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExamenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'ADMIN';
    }

    public function rules(): array
    {
        return [
            'idCours'           => 'sometimes|integer|exists:cours,idCours',
            'idGroupe'          => 'nullable|integer|exists:groupe,idGroupe',
            'titreExamen'       => 'sometimes|string|max:200',
            'descriptionExamen' => 'nullable|string',
            'dureeMinutes'      => 'sometimes|integer|min:1|max:360',
            'baremeTotal'       => 'nullable|numeric|min:1',
            'statutExamen'      => 'sometimes|in:BROUILLON,PUBLIE,DESACTIVE',
            'dateDebut'         => 'nullable|date',
            'dateFin'           => 'nullable|date|after_or_equal:dateDebut',
        ];
    }
}
