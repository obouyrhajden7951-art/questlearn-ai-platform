<?php

namespace App\Services;

use App\Exceptions\OrderAlreadyExistsException;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Ressource;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ChapitreService
{
    public function __construct(private readonly RessourceStorage $resourceStorage) {}

    /**
     * Create a chapter in a course.
     * Enforces positive order and unique order within the course.
     */
    public function createChapitre(int $idCours, array $data): Chapitre
    {
        Cours::findOrFail($idCours);

        $ordre = (int) $data['ordreChapitre'];

        $exists = Chapitre::where('idCours', $idCours)
            ->where('ordreChapitre', $ordre)
            ->exists();

        if ($exists) {
            throw new OrderAlreadyExistsException("L'ordre {$ordre} est déjà utilisé par un autre chapitre dans ce cours.");
        }

        return Chapitre::create([
            'idCours' => $idCours,
            'titreChapitre' => $data['titreChapitre'],
            'descriptionChapitre' => $data['descriptionChapitre'] ?? null,
            'ordreChapitre' => $ordre,
        ]);
    }

    /**
     * List chapters of a course sorted by ordreChapitre.
     */
    public function getChapitresByCours(int $idCours): Collection
    {
        Cours::findOrFail($idCours);

        return Chapitre::where('idCours', $idCours)
            ->withCount(['lecons', 'objectifsPedagogiques'])
            ->orderBy('ordreChapitre', 'asc')
            ->get();
    }

    /**
     * Get detailed view of a chapter.
     */
    public function getChapitreDetails(int $idChapitre): Chapitre
    {
        return Chapitre::with([
            'cours',
            'lecons.ressources',
            'objectifsPedagogiques',
        ])
            ->findOrFail($idChapitre);
    }

    /**
     * Update a chapter.
     */
    public function updateChapitre(int $idChapitre, array $data): Chapitre
    {
        $chapitre = Chapitre::findOrFail($idChapitre);

        if (isset($data['ordreChapitre'])) {
            $ordre = (int) $data['ordreChapitre'];
            $exists = Chapitre::where('idCours', $chapitre->idCours)
                ->where('ordreChapitre', $ordre)
                ->where('idChapitre', '!=', $idChapitre)
                ->exists();

            if ($exists) {
                throw new OrderAlreadyExistsException("L'ordre {$ordre} est déjà utilisé par un autre chapitre dans ce cours.");
            }

            $chapitre->ordreChapitre = $ordre;
        }

        if (isset($data['titreChapitre'])) {
            $chapitre->titreChapitre = $data['titreChapitre'];
        }

        if (array_key_exists('descriptionChapitre', $data)) {
            $chapitre->descriptionChapitre = $data['descriptionChapitre'];
        }

        if (isset($data['statutPublication'])) {
            $chapitre->statutPublication = $data['statutPublication'];
        }

        $chapitre->save();

        return $chapitre->fresh(['cours', 'lecons', 'objectifsPedagogiques']);
    }

    /**
     * Delete a chapter and clean up storage files of associated resources.
     */
    public function deleteChapitre(int $idChapitre): void
    {
        $chapitre = Chapitre::with('lecons.ressources')->findOrFail($idChapitre);
        $paths = [];

        DB::transaction(function () use ($chapitre, &$paths): void {
            DB::table('objectif_pedagogique')->where('idChapitre', $chapitre->idChapitre)->delete();

            foreach ($chapitre->lecons as $lecon) {
                foreach ($lecon->ressources as $ressource) {
                    if ($ressource->cheminFichier) {
                        $paths[] = $ressource->cheminFichier;
                    }

                    RessourceService::assertCanDelete($ressource);
                    DB::table('transcription')->where('idRessource', $ressource->idRessource)->delete();
                    $ressource->delete();
                }

                $lecon->delete();
            }

            $chapitre->delete();
        });

        foreach (array_unique($paths) as $path) {
            if (! Ressource::where('cheminFichier', $path)->exists()) {
                $this->resourceStorage->delete($path);
            }
        }
    }
}
