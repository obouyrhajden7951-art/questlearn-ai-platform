<?php

namespace App\Services;

use App\Models\Parcours;
use App\Models\ProgressionEtudiant;
use App\Models\RegleXP;
use App\Models\Tentative;
use App\Models\TransactionXP;
use App\Models\Utilisateur;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class XPService
{
    /** Attribue une règle métier uniquement si son code existe et est actif. */
    public function attribuerXPParCode(
        Utilisateur $etudiant,
        string $codeRegle,
        string $cleIdempotence,
        string $motif,
        ?int $idTentative = null,
        ?int $idProgression = null,
        ?int $idParcours = null,
    ): array {
        $existante = TransactionXP::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('cleIdempotence', $cleIdempotence)
            ->first();
        if ($existante) {
            return ['transaction' => $existante, 'created' => false, 'skipped' => false, 'reason' => null];
        }

        $regle = RegleXP::where('codeRegleXP', $codeRegle)->first();
        if (! $regle || ! $regle->actif) {
            $reason = $regle ? 'inactive' : 'missing';
            Log::warning('Récompense XP ignorée : règle absente ou inactive.', [
                'codeRegleXP' => $codeRegle,
                'reason' => $reason,
                'idUtilisateur' => $etudiant->idUtilisateur,
                'cleIdempotence' => $cleIdempotence,
            ]);

            return ['transaction' => null, 'created' => false, 'skipped' => true, 'reason' => $reason];
        }

        $resultat = $this->attribuerXP(
            $etudiant,
            (int) $regle->idRegleXP,
            $cleIdempotence,
            $motif,
            $idTentative,
            $idProgression,
            $idParcours,
        );

        return $resultat + ['skipped' => false, 'reason' => null];
    }

    /**
     * Attribue le montant défini par une règle active, sans accepter de montant fourni par l'appelant.
     *
     * @return array{transaction: TransactionXP, created: bool}
     */
    public function attribuerXP(
        Utilisateur $etudiant,
        int $idRegleXP,
        string $cleIdempotence,
        string $motif,
        ?int $idTentative = null,
        ?int $idProgression = null,
        ?int $idParcours = null,
    ): array {
        $this->validerEntrees($idRegleXP, $cleIdempotence, $motif, $idTentative, $idProgression, $idParcours);

        try {
            return DB::transaction(function () use (
                $etudiant,
                $idRegleXP,
                $cleIdempotence,
                $motif,
                $idTentative,
                $idProgression,
                $idParcours,
            ): array {
                // Sérialise les octrois d'un étudiant sur les moteurs prenant en charge les verrous de ligne.
                $etudiantVerrouille = Utilisateur::whereKey($etudiant->idUtilisateur)
                    ->where('role', Utilisateur::ROLE_ETUDIANT)
                    ->lockForUpdate()
                    ->first();
                if (! $etudiantVerrouille) {
                    throw new NotFoundHttpException('Étudiant introuvable.');
                }

                $existante = TransactionXP::where('idUtilisateur', $etudiantVerrouille->idUtilisateur)
                    ->where('cleIdempotence', $cleIdempotence)
                    ->first();
                if ($existante) {
                    return ['transaction' => $existante, 'created' => false];
                }

                $regle = RegleXP::whereKey($idRegleXP)->lockForUpdate()->first();
                if (! $regle) {
                    throw new NotFoundHttpException('Règle XP introuvable.');
                }
                if (! $regle->actif) {
                    throw new UnprocessableEntityHttpException('Cette règle XP est inactive.');
                }
                if ((int) $regle->montantXP <= 0) {
                    throw new UnprocessableEntityHttpException('Le montant de la règle XP doit être strictement positif.');
                }

                $this->verifierSourceAppartientEtudiant(
                    $etudiantVerrouille,
                    $idTentative,
                    $idProgression,
                    $idParcours,
                );

                $transaction = TransactionXP::create([
                    'idUtilisateur' => $etudiantVerrouille->idUtilisateur,
                    'idRegleXP' => $regle->idRegleXP,
                    'montantXP' => (int) $regle->montantXP,
                    'idTentative' => $idTentative,
                    'idProgression' => $idProgression,
                    'idParcours' => $idParcours,
                    'cleIdempotence' => $cleIdempotence,
                    'motif' => $motif,
                    'dateTransactionXP' => now(),
                ]);

                return ['transaction' => $transaction, 'created' => true];
            }, 3);
        } catch (QueryException $exception) {
            if (! $this->estDoublonIdempotence($exception)) {
                throw $exception;
            }

            $existante = TransactionXP::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('cleIdempotence', $cleIdempotence)
                ->first();
            if (! $existante) {
                throw $exception;
            }

            return ['transaction' => $existante, 'created' => false];
        }
    }

    /** Calcule le solde XP depuis le journal, qui reste la source de vérité. */
    public function calculerTotalXP(int $idUtilisateur): int
    {
        $this->chargerEtudiant($idUtilisateur);

        return (int) TransactionXP::where('idUtilisateur', $idUtilisateur)->sum('montantXP');
    }

    /**
     * Historique limité à l'étudiant fourni par l'appelant autorisé.
     * Aucun identifiant cible séparé n'est accepté.
     */
    public function getHistoriqueXP(Utilisateur $etudiant, int $perPage = 15): LengthAwarePaginator
    {
        $etudiantAutorise = $this->chargerEtudiant((int) $etudiant->idUtilisateur);

        return TransactionXP::where('idUtilisateur', $etudiantAutorise->idUtilisateur)
            ->with('regle')
            ->orderByDesc('dateTransactionXP')
            ->orderByDesc('idTransactionXP')
            ->paginate(min(max($perPage, 1), 100));
    }

    private function chargerEtudiant(int $idUtilisateur): Utilisateur
    {
        $etudiant = Utilisateur::whereKey($idUtilisateur)
            ->where('role', Utilisateur::ROLE_ETUDIANT)
            ->first();

        if (! $etudiant) {
            throw new NotFoundHttpException('Étudiant introuvable.');
        }

        return $etudiant;
    }

    private function validerEntrees(
        int $idRegleXP,
        string $cleIdempotence,
        string $motif,
        ?int $idTentative,
        ?int $idProgression,
        ?int $idParcours,
    ): void {
        if ($idRegleXP < 1) {
            throw new UnprocessableEntityHttpException('Identifiant de règle XP invalide.');
        }
        if (trim($cleIdempotence) === '' || Str::length($cleIdempotence) > 160) {
            throw new UnprocessableEntityHttpException('La clé d’idempotence doit contenir entre 1 et 160 caractères.');
        }
        if (trim($motif) === '' || Str::length($motif) > 250) {
            throw new UnprocessableEntityHttpException('Le motif doit contenir entre 1 et 250 caractères.');
        }

        $sourcesRenseignees = array_filter(
            [$idTentative, $idProgression, $idParcours],
            static fn (?int $id): bool => $id !== null,
        );
        if (count($sourcesRenseignees) !== 1) {
            throw new UnprocessableEntityHttpException('Une et une seule source de récompense doit être fournie.');
        }
    }

    private function verifierSourceAppartientEtudiant(
        Utilisateur $etudiant,
        ?int $idTentative,
        ?int $idProgression,
        ?int $idParcours,
    ): void {
        if ($idTentative !== null) {
            $appartient = Tentative::where('idTentative', $idTentative)
                ->where('idUtilisateur', $etudiant->idUtilisateur)
                ->exists();
        } elseif ($idProgression !== null) {
            $appartient = ProgressionEtudiant::where('idProgression', $idProgression)
                ->where('idUtilisateur', $etudiant->idUtilisateur)
                ->exists();
        } else {
            $appartient = Parcours::whereKey($idParcours)->exists()
                && $etudiant->appartenances()
                    ->whereHas('groupe', fn ($query) => $query->where('idParcours', $idParcours))
                    ->exists();
        }

        if (! $appartient) {
            throw new NotFoundHttpException('Source de récompense introuvable pour cet étudiant.');
        }
    }

    /** N'interprète que les violations de la clé unique cible, jamais une erreur SQL générique. */
    private function estDoublonIdempotence(QueryException $exception): bool
    {
        $errorInfo = $exception->errorInfo ?? [];
        $driverCode = (int) ($errorInfo[1] ?? 0);
        $message = strtolower($exception->getMessage());

        if ($driverCode === 1062) {
            return str_contains($message, 'uq_transaction_xp_idempotence');
        }

        return $driverCode === 19
            && str_contains($message, 'unique constraint failed: transaction_xp.idutilisateur, transaction_xp.cleidempotence');
    }
}
