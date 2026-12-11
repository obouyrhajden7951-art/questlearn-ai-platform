<?php

namespace App\Services;

use App\Models\Defi;
use App\Models\Indice;
use App\Exceptions\MaxIndicesReachedException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class IndiceService
{
    public function __construct(protected DefiService $defiService) {}

    /**
     * Ajouter un indice à un défi (maximum 3 indices, ordres 1, 2, 3).
     */
    public function addIndice(int $idDefi, array $data): Indice
    {
        $defi = Defi::find($idDefi);
        if (!$defi) {
            throw new NotFoundHttpException("Défi non trouvé.");
        }

        $totalIndices = Indice::where('idDefi', $idDefi)->count();
        if ($totalIndices >= 3) {
            throw new MaxIndicesReachedException("Le défi a déjà atteint le nombre maximum de 3 indices.");
        }

        $ordre = (int) $data['ordreIndice'];
        if (!in_array($ordre, [1, 2, 3], true)) {
            throw new UnprocessableEntityHttpException("L'ordre d'un indice doit être obligatoirement 1, 2 ou 3.");
        }

        // Vérifier si l'ordre est déjà pris
        if (Indice::where('idDefi', $idDefi)->where('ordreIndice', $ordre)->exists()) {
            throw new UnprocessableEntityHttpException("Un indice avec l'ordre {$ordre} existe déjà pour ce défi.");
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($defi, $data, $ordre) {
            $this->defiService->verifierAbsenceHistoriquePourModification((int) $defi->idDefi);
            $indice = Indice::create([
                'idDefi' => $defi->idDefi,
                'contenuIndice' => $data['contenuIndice'],
                'ordreIndice' => $ordre,
            ]);
            $this->defiService->markPendingValidation($defi->idDefi);

            return $indice;
        });
    }

    /**
     * Modifier un indice.
     */
    public function updateIndice(int $idIndice, array $data): Indice
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($idIndice, $data): Indice {
            $indice = Indice::whereKey($idIndice)->lockForUpdate()->first();
            if (!$indice) {
                throw new NotFoundHttpException("Indice non trouvé.");
            }

            $this->defiService->verifierAbsenceHistoriquePourModification((int) $indice->idDefi);

            if (isset($data['ordreIndice'])) {
                $ordre = (int) $data['ordreIndice'];
                if (!in_array($ordre, [1, 2, 3], true)) {
                    throw new UnprocessableEntityHttpException("L'ordre d'un indice doit être obligatoirement 1, 2 ou 3.");
                }

                if ($ordre !== $indice->ordreIndice) {
                    $existe = Indice::where('idDefi', $indice->idDefi)
                        ->where('ordreIndice', $ordre)
                        ->where('idIndice', '!=', $indice->idIndice)
                        ->exists();

                    if ($existe) {
                        throw new UnprocessableEntityHttpException("Un indice avec l'ordre {$ordre} existe déjà pour ce défi.");
                    }
                    $indice->ordreIndice = $ordre;
                }
            }

            if (isset($data['contenuIndice'])) {
                $indice->contenuIndice = $data['contenuIndice'];
            }

            $indice->save();
            $this->defiService->markPendingValidation($indice->idDefi);

            return $indice;
        });
    }

    /**
     * Supprimer un indice.
     */
    public function deleteIndice(int $idIndice): void
    {
        $indice = Indice::find($idIndice);
        if (!$indice) {
            throw new NotFoundHttpException("Indice non trouvé.");
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($indice) {
            $this->defiService->verifierAbsenceHistoriquePourModification((int) $indice->idDefi);
            $indice->delete();
            $this->defiService->markPendingValidation($indice->idDefi);
        });
    }
}
