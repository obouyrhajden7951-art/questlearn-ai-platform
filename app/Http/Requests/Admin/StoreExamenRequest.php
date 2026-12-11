<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreExamenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'ADMIN';
    }

    public function rules(): array
    {
        return [
            'idCours'           => 'required|integer|exists:cours,idCours',
            'idGroupe'          => 'nullable|integer|exists:groupe,idGroupe',
            'titreExamen'       => 'required|string|max:200',
            'descriptionExamen' => 'nullable|string',
            'dureeMinutes'      => 'required|integer|min:1|max:360',
            'baremeTotal'       => 'nullable|numeric|min:1',
            'dateDebut'         => 'nullable|date',
            'dateFin'           => 'nullable|date|after_or_equal:dateDebut',
        ];
    }
}
