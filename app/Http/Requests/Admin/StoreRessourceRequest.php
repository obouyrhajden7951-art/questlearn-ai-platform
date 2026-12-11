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
        $urlExterne = trim((string) $this->input('urlExterne', ''));
        $externalVideo = $type === Ressource::TYPE_VIDEO && $urlExterne !== '';

        $mimeRules = [$externalVideo ? 'nullable' : 'required', 'file', "max:{$maxKb}"];

        if ($type === Ressource::TYPE_PDF) {
            $mimeRules[] = 'mimes:pdf';
        } elseif ($type === Ressource::TYPE_IMAGE) {
            $mimeRules[] = 'mimes:jpg,jpeg,png,webp,gif,svg';
        } elseif ($type === Ressource::TYPE_VIDEO) {
            $mimeRules[] = 'mimes:mp4,mov,avi,webm,mkv';
        }

        return [
            'titreRessource' => ['required', 'string', 'max:200'],
            'typeRessource' => ['required', Rule::in(Ressource::TYPES)],
            'descriptionRessource' => ['nullable', 'string'],
            'fichier' => $mimeRules,
            'urlExterne' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, \Closure $fail) use ($type): void {
                if (! is_string($value) || trim($value) === '') {
                    return;
                }
                if ($type !== Ressource::TYPE_VIDEO) {
                    $fail('L\'URL externe n\'est autorisée que pour les ressources vidéo.');

                    return;
                }
                if (app(\App\Services\ExternalVideoUrlNormalizer::class)->normalize($value) === null) {
                    $fail('URL vidéo externe invalide ou domaine non autorisé (YouTube/Vimeo uniquement).');
                }
            }],
        ];
    }

    /**
     * PHP rejette les fichiers au-delà de upload_max_filesize AVANT Laravel :
     * sans ce contrôle, l'utilisateur ne voit qu'un vague « fichier invalide ».
     */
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
                $code = $file->getError();
                // Remplace le message par défaut (« failed to upload ») par le diagnostic explicite.
                $validator->errors()->forget('fichier');
                $validator->errors()->add(
                    'fichier',
                    $messages[$code] ?? 'Le téléversement du fichier a échoué (transfert incomplet).'
                );
            }

            if ($this->file('fichier') && trim((string) $this->input('urlExterne', '')) !== '') {
                $validator->errors()->add('fichier', 'Choisissez soit un fichier téléversé, soit une URL vidéo externe, pas les deux.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'titreRessource.required' => 'Le titre de la ressource est obligatoire.',
            'typeRessource.required' => 'Le type de ressource est obligatoire.',
            'typeRessource.in' => 'Le type doit être PDF, VIDEO, IMAGE, SCHEMA ou AUTRE.',
            'fichier.required' => 'Le fichier est obligatoire.',
            'fichier.file' => 'Le document téléversé doit être un fichier valide.',
            'fichier.uploaded' => 'Le téléversement du fichier a échoué : vérifiez la taille du fichier (limite serveur) puis réessayez.',
            'fichier.max' => 'La taille du fichier dépasse la limite autorisée.',
            'fichier.mimes' => 'Le format du fichier ne correspond pas au type sélectionné.',
        ];
    }
}
