<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation de l'image de couverture d'un cours (admin uniquement,
 * le groupe de routes porte déjà role:ADMIN).
 * La règle mimes: vérifie le type MIME réel deviné depuis le contenu
 * du fichier ; le nom et l'extension fournis par le client sont ignorés
 * (le stockage génère un nom côté serveur).
 */
class UpdateImageCouvertureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    public function rules(): array
    {
        $maxKb = (int) config('pedagogie.images_couverture.max_file_size_kb', 5120);
        $extensions = implode(',', config('pedagogie.images_couverture.extensions', ['jpg', 'jpeg', 'png', 'webp']));

        return [
            'image' => ['required', 'file', "max:{$maxKb}", "mimes:{$extensions}"],
        ];
    }

    /**
     * PHP rejette les fichiers au-delà de upload_max_filesize AVANT Laravel :
     * même diagnostic explicite que pour les ressources pédagogiques.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $file = $this->file('image');
            if ($file && $file->getError() !== UPLOAD_ERR_OK) {
                $messages = [
                    UPLOAD_ERR_INI_SIZE => 'L’image dépasse la limite de taille du serveur PHP (upload_max_filesize). Réduisez le fichier ou augmentez upload_max_filesize dans php.ini puis redémarrez le serveur.',
                    UPLOAD_ERR_FORM_SIZE => 'L’image dépasse la taille maximale autorisée par le formulaire.',
                    UPLOAD_ERR_PARTIAL => 'Le téléversement a été interrompu : veuillez réessayer.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire serveur indisponible pour le téléversement.',
                    UPLOAD_ERR_CANT_WRITE => 'Impossible d’écrire le fichier téléversé sur le serveur.',
                ];
                $code = $file->getError();
                $validator->errors()->forget('image');
                $validator->errors()->add(
                    'image',
                    $messages[$code] ?? 'Le téléversement de l’image a échoué (transfert incomplet).'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'image.required' => 'Une image de couverture est requise.',
            'image.file' => 'L’image téléversée doit être un fichier valide.',
            'image.max' => 'L’image dépasse la taille maximale autorisée.',
            'image.mimes' => 'Format non autorisé : JPEG, PNG ou WebP uniquement.',
        ];
    }
}
