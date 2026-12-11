<?php

namespace App\Services;

use App\Models\PersonnageIA;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class PersonnageIAService
{
    /**
     * Créer un nouveau personnage IA avec upload des assets 3D et images.
     */
    public function createPersonnage(
        array $data,
        UploadedFile $image,
        ?UploadedFile $modele3d = null,
        ?UploadedFile $animationIdle = null,
        ?UploadedFile $animationMarche = null
    ): PersonnageIA {
        $storedPaths = [];

        try {
            $cheminImage = $image->store('personnages/images', 'public');
            $this->assertStoredPath($cheminImage, 'L’image du personnage');
            $storedPaths[] = $cheminImage;

            $cheminModele = $this->storeOptionalFile($modele3d, 'personnages/modeles', $storedPaths, 'Le modèle 3D');
            $cheminIdle = $this->storeOptionalFile($animationIdle, 'personnages/animations', $storedPaths, 'L’animation idle');
            $cheminMarche = $this->storeOptionalFile($animationMarche, 'personnages/animations', $storedPaths, 'L’animation marche');

            return PersonnageIA::create([
                'nomPersonnageIA' => $data['nomPersonnageIA'],
                'typePersonnage' => $data['typePersonnage'],
                'descriptionPersonnageIA' => $data['descriptionPersonnageIA'],
                'imagePersonnage' => $cheminImage,
                'modele3d' => $cheminModele,
                'animationIdle' => $cheminIdle,
                'animationMarche' => $cheminMarche,
            ]);
        } catch (\Throwable $exception) {
            foreach ($storedPaths as $path) {
                $this->deleteFileIfUnused($path);
            }

            throw $exception;
        }
    }

    /**
     * Liste des personnages IA.
     */
    public function getPersonnages(array $filters = []): Collection
    {
        $query = PersonnageIA::query();

        if (!empty($filters['typePersonnage'])) {
            $query->where('typePersonnage', $filters['typePersonnage']);
        }

        if (!empty($filters['recherche'])) {
            $search = '%' . $filters['recherche'] . '%';
            $query->where(function ($q) use ($search) {
                $q->where('nomPersonnageIA', 'like', $search)
                  ->orWhere('descriptionPersonnageIA', 'like', $search);
            });
        }

        return $query->orderBy('nomPersonnageIA', 'asc')->get();
    }

    /**
     * Détails d'un personnage IA.
     */
    public function getPersonnageDetails(int $idPersonnage): PersonnageIA
    {
        $personnage = PersonnageIA::withCount(['etudiants as choix_etudiants_count'])->find($idPersonnage);
        if (!$personnage) {
            throw new NotFoundHttpException("Personnage IA non trouvé.");
        }

        return $personnage;
    }

    /**
     * Mettre à jour un personnage IA.
     */
    public function updatePersonnage(
        int $idPersonnage,
        array $data,
        ?UploadedFile $image = null,
        ?UploadedFile $modele3d = null,
        ?UploadedFile $animationIdle = null,
        ?UploadedFile $animationMarche = null
    ): PersonnageIA {
        $personnage = PersonnageIA::find($idPersonnage);
        if (!$personnage) {
            throw new NotFoundHttpException("Personnage IA non trouvé.");
        }

        $newPaths = [];
        $oldPaths = [];

        try {
            foreach ([
                'imagePersonnage' => [$image, 'personnages/images', 'L’image du personnage'],
                'modele3d' => [$modele3d, 'personnages/modeles', 'Le modèle 3D'],
                'animationIdle' => [$animationIdle, 'personnages/animations', 'L’animation idle'],
                'animationMarche' => [$animationMarche, 'personnages/animations', 'L’animation marche'],
            ] as $field => [$file, $directory, $label]) {
                if ($file && $file->isValid()) {
                    $newPath = $file->store($directory, 'public');
                    $this->assertStoredPath($newPath, $label);
                    $newPaths[] = $newPath;
                    $oldPaths[] = $personnage->{$field};
                    $personnage->{$field} = $newPath;
                }
            }
        } catch (\Throwable $exception) {
            foreach ($newPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        if (isset($data['nomPersonnageIA'])) {
            $personnage->nomPersonnageIA = $data['nomPersonnageIA'];
        }
        if (isset($data['typePersonnage'])) {
            $personnage->typePersonnage = $data['typePersonnage'];
        }
        if (array_key_exists('descriptionPersonnageIA', $data)) {
            $personnage->descriptionPersonnageIA = $data['descriptionPersonnageIA'];
        }

        try {
            if (! $personnage->save()) {
                throw new RuntimeException('Le personnage IA n’a pas pu être mis à jour.');
            }
        } catch (\Throwable $exception) {
            foreach ($newPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        foreach ($oldPaths as $path) {
            $this->deleteFileIfUnused($path);
        }

        return $personnage;
    }

    /**
     * Supprimer un personnage IA (si non choisi par des étudiants).
     */
    public function deletePersonnage(int $idPersonnage): void
    {
        $personnage = PersonnageIA::find($idPersonnage);
        if (!$personnage) {
            throw new NotFoundHttpException("Personnage IA non trouvé.");
        }

        if ($personnage->etudiants()->exists()) {
            throw new UnprocessableEntityHttpException("Impossible de supprimer ce personnage IA car des étudiants l'ont déjà choisi.");
        }

        if (DB::table('conversation_ia')->where('idPersonnage', $idPersonnage)->exists()) {
            throw new UnprocessableEntityHttpException("Impossible de supprimer ce personnage IA car une conversation le référence.");
        }

        $paths = [];
        foreach (['imagePersonnage', 'modele3d', 'animationIdle', 'animationMarche'] as $fileField) {
            if ($personnage->$fileField) {
                $paths[] = $personnage->$fileField;
            }
        }

        if (! $personnage->delete()) {
            throw new RuntimeException('Le personnage IA n’a pas pu être supprimé.');
        }

        foreach ($paths as $path) {
            $this->deleteFileIfUnused($path);
        }
    }

    private function storeOptionalFile(?UploadedFile $file, string $directory, array &$storedPaths, string $label): ?string
    {
        if (! $file || ! $file->isValid()) {
            return null;
        }

        $path = $file->store($directory, 'public');
        $this->assertStoredPath($path, $label);
        $storedPaths[] = $path;

        return $path;
    }

    private function assertStoredPath(mixed $path, string $label): void
    {
        if (! is_string($path) || $path === '') {
            throw new RuntimeException("{$label} n’a pas pu être enregistré.");
        }
    }

    private function deleteFileIfUnused(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        $usedByPersonnage = DB::table('personnage_ia')
            ->where('imagePersonnage', $path)
            ->orWhere('modele3d', $path)
            ->orWhere('animationIdle', $path)
            ->orWhere('animationMarche', $path)
            ->exists();
        $usedBySalle = DB::table('salle_jeu')
            ->where('cheminImage3d', $path)
            ->orWhere('cheminScene3d', $path)
            ->exists();

        if (! $usedByPersonnage && ! $usedBySalle) {
            Storage::disk('public')->delete($path);
        }
    }
}
