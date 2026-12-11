<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\PersonnageIA;

class StorePersonnageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nomPersonnageIA' => 'required|string|max:100',
            'typePersonnage' => 'required|in:' . implode(',', PersonnageIA::GENRES),
            'descriptionPersonnageIA' => 'required|string',
            'imagePersonnage' => 'required|file|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'modele3d' => 'nullable|file|max:51200',
            'animationIdle' => 'nullable|file|max:51200',
            'animationMarche' => 'nullable|file|max:51200',
        ];
    }
}
