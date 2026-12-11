<?php

namespace App\Services;

use App\Models\Chapitre;
use App\Models\ObjectifPedagogique;
use Illuminate\Support\Collection;

class ObjectifPedagogiqueService
{
    /**
     * Create an objective for a chapter.
     */
    public function createObjectif(int $idChapitre, array $data): ObjectifPedagogique
    {
        Chapitre::findOrFail($idChapitre);

        return ObjectifPedagogique::create([
            'idChapitre' => $idChapitre,
            'libelle' => $data['libelle'],
            'descriptionObjectifPedagogique' => $data['descriptionObjectifPedagogique'] ?? null,
        ]);
    }

    /**
     * List objectives of a chapter.
     */
    public function getObjectifsByChapitre(int $idChapitre): Collection
    {
        Chapitre::findOrFail($idChapitre);

        return ObjectifPedagogique::where('idChapitre', $idChapitre)
            ->orderBy('idObjectif', 'asc')
            ->get();
    }

    /**
     * Update an objective.
     */
    public function updateObjectif(int $idObjectif, array $data): ObjectifPedagogique
    {
        $objectif = ObjectifPedagogique::findOrFail($idObjectif);

        $objectif->update([
            'libelle' => $data['libelle'] ?? $objectif->libelle,
            'descriptionObjectifPedagogique' => array_key_exists('descriptionObjectifPedagogique', $data)
                ? $data['descriptionObjectifPedagogique']
                : $objectif->descriptionObjectifPedagogique,
        ]);

        return $objectif->fresh();
    }

    /**
     * Delete an objective.
     */
    public function deleteObjectif(int $idObjectif): void
    {
        $objectif = ObjectifPedagogique::findOrFail($idObjectif);
        $objectif->delete();
    }
}
