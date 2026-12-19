<?php

namespace App\Services;

use App\Exceptions\SalleVerrouilleeException;
use App\Models\CleJeu;
use App\Models\ConsommationCle;
use App\Models\Defi;
use App\Models\ObtentionCle;
use App\Models\SalleJeu;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Clés de jeu : obtention selon conditions, solde par étudiant, consommation
 * idempotente pour déverrouiller une salle ou un défi.
 */
class CleService
{
    public const EVENEMENT_SALLE_VALIDEE = 'SALLE_VALIDEE';
    public const EVENEMENT_DEFI_REUSSI = 'DEFI_REUSSI';
    public const EVENEMENT_CHAPITRE_TERMINE = 'CHAPITRE_TERMINE';

    /** Catalogue des clés avec solde de l'étudiant. */
    public function catalogue(Utilisateur $etudiant): array
    {
        $cles = CleJeu::where('actif', true)->orderBy('nomCle')->get();

        $obtentions = ObtentionCle::where('idUtilisateur', $etudiant->idUtilisateur)
            ->selectRaw('idCle, COUNT(*) as total')
            ->groupBy('idCle')
            ->pluck('total', 'idCle');
        $consommations = ConsommationCle::where('idUtilisateur', $etudiant->idUtilisateur)
            ->selectRaw('idCle, COUNT(*) as total')
            ->groupBy('idCle')
            ->pluck('total', 'idCle');

        return $cles->map(function (CleJeu $cle) use ($obtentions, $consommations): array {
            $obtenues = (int) ($obtentions[$cle->idCle] ?? 0);
            $consommees = (int) ($consommations[$cle->idCle] ?? 0);

            return [
                'idCle' => $cle->idCle,
                'codeCle' => $cle->codeCle,
                'nomCle' => $cle->nomCle,
                'descriptionCle' => $cle->descriptionCle,
                'iconeCle' => $cle->iconeCle,
                'conditionType' => $cle->conditionType,
                'obtenues' => $obtenues,
                'consommees' => $consommees,
                'solde' => max(0, $obtenues - $consommees),
            ];
        })->values()->all();
    }

    public function soldePour(Utilisateur $etudiant, CleJeu $cle): int
    {
        $obtenues = ObtentionCle::where('idUtilisateur', $etudiant->idUtilisateur)->where('idCle', $cle->idCle)->count();
        $consommees = ConsommationCle::where('idUtilisateur', $etudiant->idUtilisateur)->where('idCle', $cle->idCle)->count();

        return max(0, $obtenues - $consommees);
    }

    /** Attribue une clé une seule fois pour une même réussite (cleIdempotence unique). */
    public function attribuer(Utilisateur $etudiant, CleJeu $cle, string $cleIdempotence, array $contexte = []): ?ObtentionCle
    {
        if (! $cle->actif) {
            return null;
        }

        $idempotence = substr('cle:'.$etudiant->idUtilisateur.':'.$cleIdempotence, 0, 191);

        return ObtentionCle::firstOrCreate(
            ['cleIdempotence' => $idempotence],
            [
                'idUtilisateur' => $etudiant->idUtilisateur,
                'idCle' => $cle->idCle,
                'contexteObtention' => $contexte,
                'dateObtention' => now(),
            ]
        );
    }

    /**
     * Évalue les clés automatiques après un événement de jeu.
     *
     * @return list<ObtentionCle>
     */
    public function evaluerRecompenses(Utilisateur $etudiant, string $evenement, array $contexte = []): array
    {
        $cles = CleJeu::where('actif', true)
            ->where('conditionType', '!=', CleJeu::CONDITION_MANUELLE)
            ->get();

        $attribuees = [];
        foreach ($cles as $cle) {
            $correspond = match ($cle->conditionType) {
                CleJeu::CONDITION_SALLE_VALIDEE => $evenement === self::EVENEMENT_SALLE_VALIDEE
                    && ($cle->conditionIdSalle === null || (int) $cle->conditionIdSalle === (int) ($contexte['idSalle'] ?? 0)),
                CleJeu::CONDITION_DEFI_REUSSI => $evenement === self::EVENEMENT_DEFI_REUSSI
                    && ($cle->conditionIdDefi === null || (int) $cle->conditionIdDefi === (int) ($contexte['idDefi'] ?? 0)),
                CleJeu::CONDITION_CHAPITRE_TERMINE => $evenement === self::EVENEMENT_CHAPITRE_TERMINE
                    && ($cle->conditionIdChapitre === null || (int) $cle->conditionIdChapitre === (int) ($contexte['idChapitre'] ?? 0)),
                CleJeu::CONDITION_SCORE_MIN => $evenement === self::EVENEMENT_SALLE_VALIDEE
                    && $cle->conditionScoreMin !== null
                    && (float) ($contexte['score'] ?? 0) >= (float) $cle->conditionScoreMin
                    && ($cle->conditionIdSalle === null || (int) $cle->conditionIdSalle === (int) ($contexte['idSalle'] ?? 0)),
                default => false,
            };

            if (! $correspond) {
                continue;
            }

            // Référence stable par type de condition : une clé « défi » se gagne par défi,
            // une clé « salle » par salle, une clé « chapitre » par chapitre.
            $referenceCible = match ($cle->conditionType) {
                CleJeu::CONDITION_DEFI_REUSSI => 'defi:'.($contexte['idDefi'] ?? 'global'),
                CleJeu::CONDITION_CHAPITRE_TERMINE => 'chapitre:'.($contexte['idChapitre'] ?? 'global'),
                default => 'salle:'.($contexte['idSalle'] ?? 'global'),
            };
            $reference = $evenement.':'.$cle->idCle.':'.$referenceCible;

            $obtention = $this->attribuer($etudiant, $cle, $reference, $contexte);
            if ($obtention) {
                $attribuees[] = $obtention;
            }
        }

        return $attribuees;
    }

    /**
     * Variante non bloquante pour les événements métier : une erreur de clé
     * ne doit jamais faire échouer la progression ou la tentative.
     */
    public function evaluerRecompensesSansBloquer(Utilisateur $etudiant, string $evenement, array $contexte = []): void
    {
        try {
            $this->evaluerRecompenses($etudiant, $evenement, $contexte);
        } catch (\Throwable $exception) {
            \Illuminate\Support\Facades\Log::warning('Attribution de clé ignorée après erreur.', [
                'evenement' => $evenement,
                'idUtilisateur' => $etudiant->idUtilisateur,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /** Consomme une clé pour déverrouiller une cible précise (idempotent). */
    public function consommer(Utilisateur $etudiant, string $codeCle, string $cibleType, int $cibleId): ConsommationCle
    {
        $cibleType = strtoupper($cibleType);
        if (! in_array($cibleType, [ConsommationCle::CIBLE_SALLE, ConsommationCle::CIBLE_DEFI], true)) {
            throw new UnprocessableEntityHttpException('Type de cible invalide : SALLE ou DEFI attendu.');
        }

        return DB::transaction(function () use ($etudiant, $codeCle, $cibleType, $cibleId): ConsommationCle {
            // Sérialise les consommations d'un même étudiant pour éviter toute double dépense.
            Utilisateur::where('idUtilisateur', $etudiant->idUtilisateur)->lockForUpdate()->firstOrFail();

            $cle = CleJeu::where('codeCle', $codeCle)->where('actif', true)->lockForUpdate()->first();
            if (! $cle) {
                throw new NotFoundHttpException('Clé introuvable ou inactive.');
            }

            $this->assertCibleRequiertCle($cibleType, $cibleId, $cle->codeCle);

            $existante = ConsommationCle::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idCle', $cle->idCle)
                ->where('cibleType', $cibleType)
                ->where('cibleId', $cibleId)
                ->first();
            if ($existante) {
                return $existante;
            }

            if ($this->soldePour($etudiant, $cle) < 1) {
                throw new UnprocessableEntityHttpException("Vous ne possédez pas la clé « {$cle->nomCle} » nécessaire.");
            }

            return ConsommationCle::create([
                'idUtilisateur' => $etudiant->idUtilisateur,
                'idCle' => $cle->idCle,
                'cibleType' => $cibleType,
                'cibleId' => $cibleId,
                'cleIdempotence' => substr("consommation:{$etudiant->idUtilisateur}:{$cle->codeCle}:{$cibleType}:{$cibleId}", 0, 191),
                'dateConsommation' => now(),
            ]);
        }, 3);
    }

    public function aConsomme(Utilisateur $etudiant, string $codeCle, string $cibleType, int $cibleId): bool
    {
        return ConsommationCle::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('cibleType', strtoupper($cibleType))
            ->where('cibleId', $cibleId)
            ->whereHas('cle', fn ($q) => $q->where('codeCle', $codeCle))
            ->exists();
    }

    public function assertSalleAccessible(Utilisateur $etudiant, SalleJeu $salle): void
    {
        if ($salle->cleRequiseCode && ! $this->aConsomme($etudiant, $salle->cleRequiseCode, ConsommationCle::CIBLE_SALLE, (int) $salle->idSalle)) {
            throw new SalleVerrouilleeException("Cette salle nécessite la clé « {$salle->cleRequiseCode} » pour être ouverte.");
        }
    }

    public function assertDefiAccessible(Utilisateur $etudiant, Defi $defi): void
    {
        if ($defi->cleRequiseCode && ! $this->aConsomme($etudiant, $defi->cleRequiseCode, ConsommationCle::CIBLE_DEFI, (int) $defi->idDefi)) {
            throw new SalleVerrouilleeException("Ce défi nécessite la clé « {$defi->cleRequiseCode} » pour être ouvert.");
        }
    }

    private function assertCibleRequiertCle(string $cibleType, int $cibleId, string $codeCle): void
    {
        $requise = $cibleType === ConsommationCle::CIBLE_SALLE
            ? SalleJeu::whereKey($cibleId)->value('cleRequiseCode')
            : Defi::whereKey($cibleId)->value('cleRequiseCode');

        if (! $requise || $requise !== $codeCle) {
            throw new UnprocessableEntityHttpException("La clé « {$codeCle} » n'est pas requise pour cette cible.");
        }
    }

    /** Catalogue complet pour l'administration, avec compteurs d'utilisation. */
    public function adminIndex(): array
    {
        return CleJeu::withCount(['obtentions', 'consommations'])
            ->orderBy('nomCle')
            ->get()
            ->map(fn (CleJeu $cle) => [
                'idCle' => $cle->idCle,
                'codeCle' => $cle->codeCle,
                'nomCle' => $cle->nomCle,
                'descriptionCle' => $cle->descriptionCle,
                'iconeCle' => $cle->iconeCle,
                'conditionType' => $cle->conditionType,
                'conditionIdSalle' => $cle->conditionIdSalle,
                'conditionIdDefi' => $cle->conditionIdDefi,
                'conditionIdChapitre' => $cle->conditionIdChapitre,
                'conditionScoreMin' => $cle->conditionScoreMin,
                'actif' => $cle->actif,
                'obtentions' => (int) $cle->obtentions_count,
                'consommations' => (int) $cle->consommations_count,
            ])
            ->all();
    }

    public function creerCle(array $data): CleJeu
    {
        return CleJeu::create($this->normaliserDonneesCle($data));
    }

    public function mettreAJourCle(CleJeu $cle, array $data): CleJeu
    {
        $cle->update($this->normaliserDonneesCle($data, $cle));
        return $cle->fresh();
    }

    public function supprimerCle(CleJeu $cle): void
    {
        if ($cle->obtentions()->exists() || $cle->consommations()->exists()) {
            throw new UnprocessableEntityHttpException(
                'Impossible de supprimer cette clé : des obtentions ou consommations étudiantes existent.'
            );
        }

        $cle->delete();
    }

    private function normaliserDonneesCle(array $data, ?CleJeu $cle = null): array
    {
        $conditionType = $data['conditionType'] ?? $cle?->conditionType ?? CleJeu::CONDITION_MANUELLE;
        if (! in_array($conditionType, CleJeu::CONDITIONS, true)) {
            throw new UnprocessableEntityHttpException('Condition d’obtention de clé invalide.');
        }

        return [
            'codeCle' => isset($data['codeCle']) ? strtoupper(trim((string) $data['codeCle'])) : $cle?->codeCle,
            'nomCle' => $data['nomCle'] ?? $cle?->nomCle,
            'descriptionCle' => array_key_exists('descriptionCle', $data) ? $data['descriptionCle'] : $cle?->descriptionCle,
            'iconeCle' => array_key_exists('iconeCle', $data) ? $data['iconeCle'] : $cle?->iconeCle,
            'conditionType' => $conditionType,
            'conditionIdSalle' => array_key_exists('conditionIdSalle', $data) ? $data['conditionIdSalle'] : $cle?->conditionIdSalle,
            'conditionIdDefi' => array_key_exists('conditionIdDefi', $data) ? $data['conditionIdDefi'] : $cle?->conditionIdDefi,
            'conditionIdChapitre' => array_key_exists('conditionIdChapitre', $data) ? $data['conditionIdChapitre'] : $cle?->conditionIdChapitre,
            'conditionScoreMin' => array_key_exists('conditionScoreMin', $data) ? $data['conditionScoreMin'] : $cle?->conditionScoreMin,
            'actif' => array_key_exists('actif', $data) ? (bool) $data['actif'] : ($cle?->actif ?? true),
        ];
    }

    /** Attribution manuelle par un administrateur. */
    public function attribuerManuellement(Utilisateur $admin, CleJeu $cle, Utilisateur $etudiant, ?string $motif = null): ObtentionCle
    {
        $obtention = $this->attribuer(
            $etudiant,
            $cle,
            'manuel:'.$admin->idUtilisateur.':'.Str::uuid()->toString(),
            ['source' => 'ADMINISTRATEUR', 'idAdmin' => $admin->idUtilisateur, 'motif' => $motif]
        );

        if (! $obtention) {
            throw new UnprocessableEntityHttpException('Cette clé est inactive.');
        }

        return $obtention;
    }
}
