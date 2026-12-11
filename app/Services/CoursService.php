<?php

namespace App\Services;

use App\Models\Cours;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CoursService
{
    /**
     * Create a new course (initial status: BROUILLON).
     * Creator ID is strictly assigned from the authenticated administrator.
     */
    public function createCours(array $data, int $idAdmin): Cours
    {
        return Cours::create([
            'idUtilisateurCreateur' => $idAdmin,
            'titreCours' => $data['titreCours'],
            'descriptionCours' => $data['descriptionCours'] ?? null,
            'statutCours' => Cours::STATUT_BROUILLON,
        ]);
    }

    /**
     * List courses for administrators with search, status filtering, and chapters count.
     */
    public function getCoursAdmin(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Cours::query()
            ->with('createur')
            ->withCount('chapitres');

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where('titreCours', 'like', "%{$search}%");
        }

        if (! empty($filters['statut'])) {
            $query->where('statutCours', $filters['statut']);
        }

        return $query->orderBy('idCours', 'desc')->paginate($perPage);
    }

    /**
     * Detailed view of a course with creator, chapters, and counts.
     */
    public function getCoursDetailsAdmin(int $idCours): Cours
    {
        $cours = Cours::with([
            'createur',
            'chapitres.lecons.ressources',
            'chapitres.objectifsPedagogiques',
        ])
            ->withCount('chapitres')
            ->findOrFail($idCours);

        $nombreLecons = 0;
        $nombreRessources = 0;
        foreach ($cours->chapitres as $chapitre) {
            $nombreLecons += $chapitre->lecons->count();
            foreach ($chapitre->lecons as $lecon) {
                $nombreRessources += $lecon->ressources->count();
            }
        }

        $cours->nombreLecons = $nombreLecons;
        $cours->nombreRessources = $nombreRessources;

        return $cours;
    }

    /**
     * Update course title and description.
     */
    public function updateCours(int $idCours, array $data): Cours
    {
        $cours = Cours::findOrFail($idCours);

        $cours->update([
            'titreCours' => $data['titreCours'] ?? $cours->titreCours,
            'descriptionCours' => array_key_exists('descriptionCours', $data) ? $data['descriptionCours'] : $cours->descriptionCours,
        ]);

        return $cours->fresh('createur')->loadCount('chapitres');
    }

    /**
     * Publish a course (status = PUBLIE).
     */
    public function publierCours(int $idCours): Cours
    {
        $cours = Cours::findOrFail($idCours);
        $cours->update(['statutCours' => Cours::STATUT_PUBLIE]);

        return $cours->fresh();
    }

    /**
     * Archive a course (status = ARCHIVE).
     */
    public function archiverCours(int $idCours): Cours
    {
        $cours = Cours::findOrFail($idCours);
        $cours->update(['statutCours' => Cours::STATUT_ARCHIVE]);

        return $cours->fresh();
    }
}
