<?php

namespace App\Services;

use App\Models\SalleJeu;
use App\Models\Chapitre;
use App\Exceptions\InvalidSalleTypeChapitreException;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class SalleJeuService
{
    /**
     * Valider la cohérence entre typeSalle et idChapitre selon les triggers SQL :
     * trg_before_insert_salle_jeu / trg_before_update_salle_jeu :
     * - typeSalle = 'NIVEAU' => idChapitre NOT NULL
     * - typeSalle = 'TEST_FINAL' => idChapitre NULL
     */
    protected function validateTypeAndChapitre(string $typeSalle, ?int $idChapitre, ?int $currentSalleId = null): void
    {
        if ($typeSalle === SalleJeu::TYPE_NIVEAU) {
            if (empty($idChapitre)) {
                throw new InvalidSalleTypeChapitreException("Une salle de type 'NIVEAU' doit obligatoirement être associée à un chapitre.");
            }

            // Vérifier existence du chapitre
            if (!Chapitre::where('idChapitre', $idChapitre)->exists()) {
                throw new NotFoundHttpException("Le chapitre spécifié n'existe pas.");
            }

            // Vérifier la contrainte d'unicité uq_salle_chapitre (un chapitre ne peut être associé qu'à une seule salle)
            $existing = SalleJeu::where('idChapitre', $idChapitre);
            if ($currentSalleId) {
                $existing->where('idSalle', '!=', $currentSalleId);
            }
            if ($existing->exists()) {
                throw new UnprocessableEntityHttpException("Ce chapitre est déjà associé à une autre salle de jeu (contrainte d'unicité).");
            }
        } elseif ($typeSalle === SalleJeu::TYPE_TEST_FINAL) {
            if (!empty($idChapitre)) {
                throw new InvalidSalleTypeChapitreException("Une salle de type 'TEST_FINAL' ne doit pas être rattachée à un chapitre spécifique (idChapitre doit être nul).");
            }
        }
    }

    /**
     * Créer une salle de jeu avec upload optionnel de l'image 3D et scène 3D.
     */
    public function createSalle(array $data, ?UploadedFile $image3d = null, ?UploadedFile $scene3d = null): SalleJeu
    {
        $typeSalle = $data['typeSalle'];
        $idChapitre = isset($data['idChapitre']) && $data['idChapitre'] !== '' ? (int)$data['idChapitre'] : null;

        $this->validateTypeAndChapitre($typeSalle, $idChapitre);

        if ((int)$data['ordreSalleJeu'] < 1) {
            throw new UnprocessableEntityHttpException("L'ordre de la salle de jeu doit être supérieur ou égal à 1.");
        }

        $storedPaths = [];

        try {
            $cheminImage3d = null;
            if ($image3d && $image3d->isValid()) {
                $cheminImage3d = $image3d->store('salles/images', 'public');
                if (! is_string($cheminImage3d) || $cheminImage3d === '') {
                    throw new RuntimeException('L’image de la salle n’a pas pu être enregistrée.');
                }
                $storedPaths[] = $cheminImage3d;
            }

            $cheminScene3d = null;
            if ($scene3d && $scene3d->isValid()) {
                $cheminScene3d = $scene3d->store('salles/scenes', 'public');
                if (! is_string($cheminScene3d) || $cheminScene3d === '') {
                    throw new RuntimeException('La scène 3D de la salle n’a pas pu être enregistrée.');
                }
                $storedPaths[] = $cheminScene3d;
            }

            return SalleJeu::create([
                'idChapitre' => $idChapitre,
                'nomSalle' => $data['nomSalle'],
                'descriptionSalleJeu' => $data['descriptionSalleJeu'] ?? null,
                'ordreSalleJeu' => (int)$data['ordreSalleJeu'],
                'typeSalle' => $typeSalle,
                'cheminImage3d' => $cheminImage3d,
                'cheminScene3d' => $cheminScene3d,
            ]);
        } catch (\Throwable $exception) {
            foreach ($storedPaths as $path) {
                $this->deleteFileIfUnused($path);
            }

            throw $exception;
        }
    }

    /**
     * Liste paginée des salles de jeu.
     */
    public function getSalles(array $filters = []): LengthAwarePaginator
    {
        $query = SalleJeu::with(['chapitre:idChapitre,titreChapitre,idCours', 'defis:idDefi,idSalle,typeDefi,statutValidation,dateRetrait']);

        if (!empty($filters['typeSalle'])) {
            $query->where('typeSalle', $filters['typeSalle']);
        }

        if (!empty($filters['idChapitre'])) {
            $query->where('idChapitre', $filters['idChapitre']);
        }

        if (!empty($filters['recherche'])) {
            $search = '%' . $filters['recherche'] . '%';
            $query->where(function ($q) use ($search) {
                $q->where('nomSalle', 'like', $search)
                  ->orWhere('descriptionSalleJeu', 'like', $search);
            });
        }

        $perPage = isset($filters['per_page']) ? (int)$filters['per_page'] : 15;
        return $query->orderBy('ordreSalleJeu', 'asc')->paginate($perPage);
    }

    /**
     * Détails d'une salle de jeu avec chapitre et parcours associés.
     */
    public function getSalleDetails(int $idSalle): SalleJeu
    {
        $salle = SalleJeu::with(['chapitre.cours', 'etapesParcours.parcours'])->find($idSalle);
        if (!$salle) {
            throw new NotFoundHttpException("Salle de jeu non trouvée.");
        }

        return $salle;
    }

    /**
     * Mettre à jour une salle de jeu.
     */
    public function updateSalle(int $idSalle, array $data, ?UploadedFile $image3d = null, ?UploadedFile $scene3d = null): SalleJeu
    {
        $salle = SalleJeu::find($idSalle);
        if (!$salle) {
            throw new NotFoundHttpException("Salle de jeu non trouvée.");
        }

        $typeSalle = $data['typeSalle'] ?? $salle->typeSalle;
        $idChapitre = array_key_exists('idChapitre', $data)
            ? (!empty($data['idChapitre']) ? (int)$data['idChapitre'] : null)
            : $salle->idChapitre;

        $this->validateTypeAndChapitre($typeSalle, $idChapitre, $salle->idSalle);

        if (isset($data['ordreSalleJeu']) && (int)$data['ordreSalleJeu'] < 1) {
            throw new UnprocessableEntityHttpException("L'ordre de la salle de jeu doit être supérieur ou égal à 1.");
        }

        $oldPaths = [];
        $newPaths = [];

        try {
            if ($image3d && $image3d->isValid()) {
                $newPath = $image3d->store('salles/images', 'public');
                if (! is_string($newPath) || $newPath === '') {
                    throw new RuntimeException('La nouvelle image de la salle n’a pas pu être enregistrée.');
                }
                $oldPaths[] = $salle->cheminImage3d;
                $newPaths[] = $newPath;
                $salle->cheminImage3d = $newPath;
            }

            if ($scene3d && $scene3d->isValid()) {
                $newPath = $scene3d->store('salles/scenes', 'public');
                if (! is_string($newPath) || $newPath === '') {
                    throw new RuntimeException('La nouvelle scène 3D n’a pas pu être enregistrée.');
                }
                $oldPaths[] = $salle->cheminScene3d;
                $newPaths[] = $newPath;
                $salle->cheminScene3d = $newPath;
            }
        } catch (\Throwable $exception) {
            foreach ($newPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        if (isset($data['nomSalle'])) {
            $salle->nomSalle = $data['nomSalle'];
        }
        if (array_key_exists('descriptionSalleJeu', $data)) {
            $salle->descriptionSalleJeu = $data['descriptionSalleJeu'];
        }
        if (isset($data['ordreSalleJeu'])) {
            $salle->ordreSalleJeu = (int)$data['ordreSalleJeu'];
        }
        $salle->typeSalle = $typeSalle;
        $salle->idChapitre = $idChapitre;

        try {
            if (! $salle->save()) {
                throw new RuntimeException('La salle n’a pas pu être mise à jour.');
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

        return $salle->fresh(['chapitre.cours']);
    }

    /**
     * Supprimer une salle de jeu et nettoyer ses fichiers de stockage.
     */
    public function deleteSalle(int $idSalle): void
    {
        $salle = SalleJeu::find($idSalle);
        if (!$salle) {
            throw new NotFoundHttpException("Salle de jeu non trouvée.");
        }

        // Vérifier si utilisée dans des étapes de parcours
        if ($salle->etapesParcours()->exists()) {
            throw new UnprocessableEntityHttpException("Impossible de supprimer cette salle car elle est intégrée dans un ou plusieurs parcours pédagogiques.");
        }

        if (DB::table('defi')->where('idSalle', $idSalle)->exists()) {
            throw new UnprocessableEntityHttpException("Impossible de supprimer cette salle car elle contient un défi.");
        }

        if ($salle->progressions()->exists()) {
            throw new UnprocessableEntityHttpException("Impossible de supprimer cette salle car une progression d’étudiant y est enregistrée.");
        }

        $paths = [$salle->cheminImage3d, $salle->cheminScene3d];
        if (! $salle->delete()) {
            throw new RuntimeException('La salle n’a pas pu être supprimée.');
        }

        foreach ($paths as $path) {
            $this->deleteFileIfUnused($path);
        }
    }

    private function deleteFileIfUnused(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        $usedBySalle = DB::table('salle_jeu')
            ->where('cheminImage3d', $path)
            ->orWhere('cheminScene3d', $path)
            ->exists();
        $usedByPersonnage = DB::table('personnage_ia')
            ->where('imagePersonnage', $path)
            ->orWhere('modele3d', $path)
            ->orWhere('animationIdle', $path)
            ->orWhere('animationMarche', $path)
            ->exists();

        if (! $usedBySalle && ! $usedByPersonnage) {
            Storage::disk('public')->delete($path);
        }
    }
}
