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
            'urlExterne' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, \Closure $fail) use ($type): void {
                if (! is_string($value) || trim($value) === '') {
                    return;
                }
                if ($type !== null && $type !== Ressource::TYPE_VIDEO) {
                    $fail('L\'URL externe n\'est autorisée que pour les ressources vidéo.');

                    return;
                }
                if (app(\App\Services\ExternalVideoUrlNormalizer::class)->normalize($value) === null) {
                    $fail('URL vidéo externe invalide ou domaine non autorisé (YouTube/Vimeo uniquement).');
                }
            }],
        ];
    }

    /** Même diagnostic qu'à la création : erreurs PHP d'upload explicites. */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $file = $this->file('fichier');
            if ($file && $file->getError() !== UPLOAD_ERR_OK) {
                $messages = [
                    UPLOAD_ERR_INI_SIZE => 'Le fichier dépasse la limite de taille du serveur PHP (upload_max_filesize). Augmentez upload_max_filesize et post_max_size dans php.ini (ex. 20M/21M) puis redémarrez le serveur, ou réduisez le fichier.',
                    UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la taille maximale autorisée par le formulaire.',
                    UPLOAD_ERR_PARTIAL => 'Le téléversement a été interrompu : veuillez réessayer.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire serveur indisponible pour le téléversement.',
                    UPLOAD_ERR_CANT_WRITE => 'Impossible d’écrire le fichier téléversé sur le serveur.',
                ];
                $validator->errors()->forget('fichier');
                $validator->errors()->add('fichier', $messages[$file->getError()] ?? 'Le téléversement du fichier a échoué (transfert incomplet).');
            }
        });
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
