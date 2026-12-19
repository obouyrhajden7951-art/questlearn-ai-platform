<?php

namespace App\Services;

use App\Exceptions\OrderAlreadyExistsException;
use App\Models\Chapitre;
use App\Models\Lecon;
use App\Models\Ressource;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Services\Rag\RagAutoIndexingService;

class LeconService
{
    public function __construct(private readonly RessourceStorage $resourceStorage) {}

    /**
     * Create a lesson in a chapter.
     * Enforces positive order and unique order within the chapter.
     */
    public function createLecon(int $idChapitre, array $data): Lecon
    {
        Chapitre::findOrFail($idChapitre);

        $ordre = (int) $data['ordreLecon'];

        $exists = Lecon::where('idChapitre', $idChapitre)
            ->where('ordreLecon', $ordre)
            ->exists();

        if ($exists) {
            throw new OrderAlreadyExistsException("L'ordre {$ordre} est déjà utilisé par une autre leçon dans ce chapitre.");
        }

        return Lecon::create([
            'idChapitre' => $idChapitre,
            'titreLecon' => $data['titreLecon'],
            'contenuLecon' => $data['contenuLecon'] ?? null,
            'ordreLecon' => $ordre,
            'statutPublication' => $data['statutPublication'] ?? Lecon::STATUT_PUBLIE,
            'dureeEstimeeMinutes' => $data['dureeEstimeeMinutes'] ?? 15,
            'blocsInteractifs' => $data['blocsInteractifs'] ?? null,
            'pagesLecon' => $data['pagesLecon'] ?? null,
        ]);
    }

    /**
     * List lessons of a chapter sorted by ordreLecon.
     */
    public function getLeconsByChapitre(int $idChapitre): Collection
    {
        Chapitre::findOrFail($idChapitre);

        return Lecon::where('idChapitre', $idChapitre)
            ->withCount('ressources')
            ->orderBy('ordreLecon', 'asc')
            ->get();
    }

    /**
     * Get detailed view of a lesson.
     */
    public function getLeconDetails(int $idLecon): Lecon
    {
        return Lecon::with([
            'chapitre.cours',
            'ressources',
        ])
            ->findOrFail($idLecon);
    }

    /**
     * Update a lesson.
     */
    public function updateLecon(int $idLecon, array $data): Lecon
    {
        $lecon = Lecon::findOrFail($idLecon);

        if (isset($data['ordreLecon'])) {
            $ordre = (int) $data['ordreLecon'];
            $exists = Lecon::where('idChapitre', $lecon->idChapitre)
                ->where('ordreLecon', $ordre)
                ->where('idLecon', '!=', $idLecon)
                ->exists();

            if ($exists) {
                throw new OrderAlreadyExistsException("L'ordre {$ordre} est déjà utilisé par une autre leçon dans ce chapitre.");
            }

            $lecon->ordreLecon = $ordre;
        }

        if (isset($data['titreLecon'])) {
            $lecon->titreLecon = $data['titreLecon'];
        }

        if (array_key_exists('contenuLecon', $data)) {
            $lecon->contenuLecon = $data['contenuLecon'];
        }

        if (isset($data['statutPublication'])) {
            $lecon->statutPublication = $data['statutPublication'];
        }

        if (isset($data['dureeEstimeeMinutes'])) {
            $lecon->dureeEstimeeMinutes = (int) $data['dureeEstimeeMinutes'];
        }

        if (array_key_exists('blocsInteractifs', $data)) {
            $lecon->blocsInteractifs = $data['blocsInteractifs'];
        }

        if (array_key_exists('pagesLecon', $data)) {
            $lecon->pagesLecon = $data['pagesLecon'];
        }

        $lecon->save();

        app(RagAutoIndexingService::class)->indexLesson($lecon);

        return $lecon->fresh(['chapitre.cours', 'ressources']);
    }

    /**
     * Delete a lesson and clean up storage files of associated resources.
     */
    public function deleteLecon(int $idLecon): void
    {
        $lecon = Lecon::with('ressources')->findOrFail($idLecon);
        $paths = [];

        DB::transaction(function () use ($lecon, &$paths): void {
            foreach ($lecon->ressources as $ressource) {
                if ($ressource->cheminFichier) {
                    $paths[] = $ressource->cheminFichier;
                }

                RessourceService::assertCanDelete($ressource);
                DB::table('transcription')->where('idRessource', $ressource->idRessource)->delete();
                $ressource->delete();
            }

            $lecon->delete();
        });

        $this->deleteFilesIfUnused($paths);
    }

    /** Remove files only when the database no longer references their paths. */
    private function deleteFilesIfUnused(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            if (! Ressource::where('cheminFichier', $path)->exists()) {
                $this->resourceStorage->delete($path);
            }
        }
    }
}
