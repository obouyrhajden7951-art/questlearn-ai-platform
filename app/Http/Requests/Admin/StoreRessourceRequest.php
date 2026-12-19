<?php

namespace App\Http\Requests\Admin;

use App\Models\Ressource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRessourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxKb = config('pedagogie.ressources.max_file_size_kb', 20480);
        $type = $this->input('typeRessource');

        $mimeRules = ['required', 'file', "max:{$maxKb}"];

        if ($type === Ressource::TYPE_PDF) {
            $mimeRules[] = 'extensions:pdf';
        } elseif ($type === Ressource::TYPE_IMAGE) {
            $mimeRules[] = 'extensions:jpg,jpeg,png,webp,gif,svg';
        } elseif ($type === Ressource::TYPE_VIDEO) {
            $mimeRules[] = 'extensions:mp4,mov,avi,webm,mkv';
        }

        return [
            'titreRessource' => ['required', 'string', 'max:200'],
            'typeRessource' => ['required', Rule::in(Ressource::TYPES)],
            'descriptionRessource' => ['nullable', 'string'],
            'estTelechargeable' => ['sometimes', 'boolean'],
            'estPresentation' => ['sometimes', 'boolean'],
            'fichier' => $mimeRules,
        ];
    }

    public function messages(): array
    {
        return [
            'titreRessource.required' => 'Le titre de la ressource est obligatoire.',
            'typeRessource.required' => 'Le type de ressource est obligatoire.',
            'typeRessource.in' => 'Le type doit être PDF, VIDEO, IMAGE, SCHEMA ou AUTRE.',
            'fichier.required' => 'Le fichier est obligatoire.',
            'fichier.file' => 'Le document téléversé doit être un fichier valide.',
            'fichier.max' => 'La taille du fichier dépasse la limite autorisée.',
            'fichier.mimes' => 'Le format du fichier ne correspond pas au type sélectionné.',
        ];
    }
}
