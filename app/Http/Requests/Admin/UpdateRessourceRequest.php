<?php

namespace App\Http\Requests\Admin;

use App\Models\Ressource;
use Closure;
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
            $fileRules[] = 'extensions:pdf';
        } elseif ($type === Ressource::TYPE_IMAGE) {
            $fileRules[] = 'extensions:jpg,jpeg,png,webp,gif,svg';
        } elseif ($type === Ressource::TYPE_VIDEO) {
            $fileRules[] = 'extensions:mp4,mov,avi,webm,mkv';
        }

        return [
            'titreRessource' => [
                'sometimes',
                'required',
                'string',
                'max:200',
            ],

            'typeRessource' => [
                'sometimes',
                'required',
                Rule::in(Ressource::TYPES),
            ],

            'descriptionRessource' => [
                'nullable',
                'string',
            ],

            'fichier' => $fileRules,

            'urlExterne' => [
                'nullable',
                'string',
                'max:500',
                'prohibited_unless:typeRessource,VIDEO',
                'prohibited_with:fichier',

                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $host = strtolower(
                        (string) parse_url($value, PHP_URL_HOST)
                    );

                    $scheme = strtolower(
                        (string) parse_url($value, PHP_URL_SCHEME)
                    );

                    $allowedHosts = [
                        'youtube.com',
                        'www.youtube.com',
                        'm.youtube.com',
                        'youtu.be',
                        'www.youtu.be',
                        'vimeo.com',
                        'www.vimeo.com',
                        'player.vimeo.com',
                    ];

                    if (
                        $scheme !== 'https'
                        || !in_array($host, $allowedHosts, true)
                    ) {
                        $fail(
                            'L’URL doit être une adresse HTTPS valide de YouTube ou Vimeo.'
                        );
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'titreRessource.required' =>
                'Le titre de la ressource ne peut pas être vide.',

            'typeRessource.in' =>
                'Le type doit être PDF, VIDEO, IMAGE, SCHEMA ou AUTRE.',

            'fichier.max' =>
                'La taille du fichier dépasse la limite autorisée.',

            'fichier.extensions' =>
                'Le format du fichier ne correspond pas au type sélectionné.',

            'urlExterne.prohibited_unless' =>
                'Une URL externe est autorisée uniquement pour une vidéo.',

            'urlExterne.prohibited_with' =>
                'Vous ne pouvez pas envoyer un fichier et une URL externe ensemble.',
        ];
    }
}
