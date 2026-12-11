<?php

namespace App\Services;

use App\Models\TransactionEtoile;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class StarService
{
    public const ETOILES_INITIALES = 5;
    public const MOTIF_BIENVENUE = "Étoiles initiales à la création du compte (RG-106)";

    /**
     * Initialise la dotation de 5 étoiles pour un nouvel étudiant si pas déjà crédité.
     */
    public function initialiserEtoiles(Utilisateur $etudiant): int
    {
        return DB::transaction(function () use ($etudiant) {
            Utilisateur::whereKey($etudiant->getKey())->lockForUpdate()->firstOrFail();
            $existe = TransactionEtoile::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('typeTransaction', TransactionEtoile::TYPE_GAIN)
                ->where('motif', self::MOTIF_BIENVENUE)
                ->exists();

            if (!$existe) {
                TransactionEtoile::create([
                    'idUtilisateur' => $etudiant->idUtilisateur,
                    'idTentative' => null,
                    'nombre' => self::ETOILES_INITIALES,
                    'typeTransaction' => TransactionEtoile::TYPE_GAIN,
                    'motif' => self::MOTIF_BIENVENUE,
                    'dateTransaction' => now(),
                ]);
            }

            return $this->getSolde($etudiant);
        });
    }

    /**
     * Calcule le solde actuel d'étoiles : Somme(GAIN) - Somme(PERTE).
     */
    public function getSolde(Utilisateur $etudiant): int
    {
        $transactions = TransactionEtoile::where('idUtilisateur', $etudiant->idUtilisateur)->get();

        $gains = (int) $transactions->where('typeTransaction', TransactionEtoile::TYPE_GAIN)->sum('nombre');
        $pertes = (int) $transactions->where('typeTransaction', TransactionEtoile::TYPE_PERTE)->sum('nombre');

        $solde = $gains - $pertes;
        return max(0, $solde);
    }

    /**
     * Enregistrer un gain d'étoiles.
     */
    public function crediterEtoiles(Utilisateur $etudiant, int $nombre, string $motif, ?int $idTentative = null): TransactionEtoile
    {
        if ($nombre <= 0) {
            throw new UnprocessableEntityHttpException("Le nombre d'étoiles à créditer doit être supérieur à zéro.");
        }

        return TransactionEtoile::create([
            'idUtilisateur' => $etudiant->idUtilisateur,
            'idTentative' => $idTentative,
            'nombre' => $nombre,
            'typeTransaction' => TransactionEtoile::TYPE_GAIN,
            'motif' => $motif,
            'dateTransaction' => now(),
        ]);
    }

    /**
     * Enregistrer une perte d'étoiles (vérifie que le solde ne descend pas sous 0 - RG-112).
     */
    public function debiterEtoiles(Utilisateur $etudiant, int $nombre, string $motif, ?int $idTentative = null): TransactionEtoile
    {
        if ($nombre <= 0) {
            throw new UnprocessableEntityHttpException("Le nombre d'étoiles à débiter doit être supérieur à zéro.");
        }

        return DB::transaction(function () use ($etudiant, $nombre, $motif, $idTentative) {
            Utilisateur::whereKey($etudiant->getKey())->lockForUpdate()->firstOrFail();
            $soldeActuel = $this->getSolde($etudiant);

            if (($soldeActuel - $nombre) < 0) {
                throw new UnprocessableEntityHttpException("Solde d'étoiles insuffisant : le solde ne peut jamais descendre en dessous de 0 (RG-112).");
            }

            return TransactionEtoile::create([
                'idUtilisateur' => $etudiant->idUtilisateur,
                'idTentative' => $idTentative,
                'nombre' => $nombre,
                'typeTransaction' => TransactionEtoile::TYPE_PERTE,
                'motif' => $motif,
                'dateTransaction' => now(),
            ]);
        });
    }

    /** Débite au plus une étoile pour l'échec d'une tentative, sans solde négatif. */
    public function debiterEchecTentative(Utilisateur $etudiant, int $idTentative): ?TransactionEtoile
    {
        return DB::transaction(function () use ($etudiant, $idTentative): ?TransactionEtoile {
            $this->initialiserEtoiles($etudiant);
            Utilisateur::whereKey($etudiant->getKey())->lockForUpdate()->firstOrFail();
            $motif = 'Perte de 1 étoile après échec de tentative';
            $existante = TransactionEtoile::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idTentative', $idTentative)
                ->where('typeTransaction', TransactionEtoile::TYPE_PERTE)
                ->where('motif', $motif)
                ->first();

            if ($existante) {
                return $existante;
            }
            if ($this->getSolde($etudiant) < 1) {
                return null;
            }

            return TransactionEtoile::create([
                'idUtilisateur' => $etudiant->idUtilisateur,
                'idTentative' => $idTentative,
                'nombre' => 1,
                'typeTransaction' => TransactionEtoile::TYPE_PERTE,
                'motif' => $motif,
                'dateTransaction' => now(),
            ]);
        }, 3);
    }

    /**
     * Historique paginé des transactions d'étoiles de l'étudiant.
     */
    public function getHistorique(Utilisateur $etudiant, int $perPage = 15): LengthAwarePaginator
    {
        // S'assurer que le compte est initialisé
        $this->initialiserEtoiles($etudiant);

        return TransactionEtoile::where('idUtilisateur', $etudiant->idUtilisateur)
            ->with('tentative:idTentative,idDefi')
            ->orderBy('idTransaction', 'desc')
            ->paginate($perPage);
    }
}
