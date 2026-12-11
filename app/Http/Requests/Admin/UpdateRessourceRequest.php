<?php

namespace App\Http\Requests\Admin;

use App\Models\Ressource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRessourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxKb = config('pedagogie.ressources.max_file_size_kb', 20480);
        $type = $this->input('typeRessource');

        $fileRules = ['nullable', 'file', "max:{$maxKb}"];

        if ($type === Ressource::TYPE_PDF) {
            $fileRules[] = 'mimes:pdf';
        } elseif ($type === Ressource::TYPE_IMAGE) {
            $fileRules[] = 'mimes:jpg,jpeg,png,webp,gif,svg';
        } elseif ($type === Ressource::TYPE_VIDEO) {
            $fileRules[] = 'mimes:mp4,mov,avi,webm,mkv';
        }

        return [
            'titreRessource' => ['sometimes', 'required', 'string', 'max:200'],
            'typeRessource' => ['sometimes', 'required', Rule::in(Ressource::TYPES)],
            'descriptionRessource' => ['nullable', 'string'],
            'fichier' => $fileRules,
        ];
    }

    public function messages(): array
    {
        return [
            'titreRessource.required' => 'Le titre de la ressource ne peut pas être vide.',
            'typeRessource.in' => 'Le type doit être PDF, VIDEO, IMAGE, SCHEMA ou AUTRE.',
            'fichier.max' => 'La taille du fichier dépasse la limite autorisée.',
            'fichier.mimes' => 'Le format du fichier ne correspond pas au type sélectionné.',
        ];
    }
}
