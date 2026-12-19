<?php

namespace App\Services;

use App\Models\AttributionRecompense;
use App\Models\Badge;
use App\Models\ObtentionBadge;
use App\Models\RegleRecompense;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Moteur de récompenses configurables (badges / étoiles) déclenché par les
 * événements du jeu. L'attribution est idempotente : une même réussite ne peut
 * produire qu'une seule récompense.
 */
class RecompenseService
{
    public function __construct(protected StarService $starService) {}

    /**
     * @return list<AttributionRecompense>
     */
    public function evaluer(Utilisateur $etudiant, string $evenement, array $contexte = []): array
    {
        $regles = RegleRecompense::where('actif', true)->get();
        $attribuees = [];

        foreach ($regles as $regle) {
            if (! $this->conditionRemplie($regle, $evenement, $contexte)) {
                continue;
            }

            $attribution = $this->attribuer($etudiant, $regle, $this->reference($regle, $contexte), $contexte);
            if ($attribution) {
                $attribuees[] = $attribution;
            }
        }

        return $attribuees;
    }

    /** Variante non bloquante : une erreur de récompense ne casse pas la progression. */
    public function evaluerSansBloquer(Utilisateur $etudiant, string $evenement, array $contexte = []): void
    {
        try {
            $this->evaluer($etudiant, $evenement, $contexte);
        } catch (\Throwable $exception) {
            Log::warning('Attribution de récompense ignorée après erreur.', [
                'evenement' => $evenement,
                'idUtilisateur' => $etudiant->idUtilisateur,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /** @return list<array<string, mixed>> */
    public function adminIndex(): array
    {
        return RegleRecompense::withCount('attributions')
            ->orderBy('nomRegleRecompense')
            ->get()
            ->map(fn (RegleRecompense $regle) => [
                'idRegleRecompense' => $regle->idRegleRecompense,
                'codeRegleRecompense' => $regle->codeRegleRecompense,
                'nomRegleRecompense' => $regle->nomRegleRecompense,
                'typeRecompense' => $regle->typeRecompense,
                'codeRecompense' => $regle->codeRecompense,
                'montantEtoiles' => $regle->montantEtoiles,
                'conditionType' => $regle->conditionType,
                'conditionIdSalle' => $regle->conditionIdSalle,
                'conditionIdDefi' => $regle->conditionIdDefi,
                'conditionIdChapitre' => $regle->conditionIdChapitre,
                'conditionScoreMin' => $regle->conditionScoreMin,
                'actif' => $regle->actif,
                'attributions' => (int) $regle->attributions_count,
            ])
            ->all();
    }

    public function creer(array $data): RegleRecompense
    {
        return RegleRecompense::create($this->normaliser($data));
    }

    public function mettreAJour(RegleRecompense $regle, array $data): RegleRecompense
    {
        $regle->update($this->normaliser($data, $regle));

        return $regle->fresh();
    }

    public function supprimer(RegleRecompense $regle): void
    {
        if ($regle->attributions()->exists()) {
            throw new UnprocessableEntityHttpException(
                'Impossible de supprimer cette règle : des récompenses ont déjà été attribuées.'
            );
        }

        $regle->delete();
    }

    private function conditionRemplie(RegleRecompense $regle, string $evenement, array $contexte): bool
    {
        return match ($regle->conditionType) {
            RegleRecompense::CONDITION_DEFI_REUSSI => $evenement === 'DEFI_REUSSI'
                && ($regle->conditionIdDefi === null || (int) $regle->conditionIdDefi === (int) ($contexte['idDefi'] ?? 0)),
            RegleRecompense::CONDITION_SALLE_VALIDEE => $evenement === 'SALLE_VALIDEE'
                && ($regle->conditionIdSalle === null || (int) $regle->conditionIdSalle === (int) ($contexte['idSalle'] ?? 0)),
            RegleRecompense::CONDITION_CHAPITRE_TERMINE => $evenement === 'CHAPITRE_TERMINE'
                && ($regle->conditionIdChapitre === null || (int) $regle->conditionIdChapitre === (int) ($contexte['idChapitre'] ?? 0)),
            RegleRecompense::CONDITION_SCORE_MIN => $evenement === 'SALLE_VALIDEE'
                && $regle->conditionScoreMin !== null
                && (float) ($contexte['score'] ?? 0) >= (float) $regle->conditionScoreMin
                && ($regle->conditionIdSalle === null || (int) $regle->conditionIdSalle === (int) ($contexte['idSalle'] ?? 0)),
            default => false,
        };
    }

    private function reference(RegleRecompense $regle, array $contexte): string
    {
        $cible = match ($regle->conditionType) {
            RegleRecompense::CONDITION_DEFI_REUSSI => 'defi:'.($contexte['idDefi'] ?? 'global'),
            RegleRecompense::CONDITION_CHAPITRE_TERMINE => 'chapitre:'.($contexte['idChapitre'] ?? 'global'),
            default => 'salle:'.($contexte['idSalle'] ?? 'global'),
        };

        return $cible;
    }

    private function attribuer(Utilisateur $etudiant, RegleRecompense $regle, string $reference, array $contexte): ?AttributionRecompense
    {
        $idempotence = substr("recompense:{$etudiant->idUtilisateur}:{$regle->idRegleRecompense}:{$reference}", 0, 191);

        return DB::transaction(function () use ($etudiant, $regle, $idempotence, $contexte): ?AttributionRecompense {
            $attribution = AttributionRecompense::firstOrCreate(
                ['cleIdempotence' => $idempotence],
                [
                    'idUtilisateur' => $etudiant->idUtilisateur,
                    'idRegleRecompense' => $regle->idRegleRecompense,
                    'contexteAttribution' => $contexte,
                    'dateAttribution' => now(),
                ]
            );

            if (! $attribution->wasRecentlyCreated) {
                return null;
            }

            match ($regle->typeRecompense) {
                RegleRecompense::TYPE_BADGE => $this->attribuerBadge($etudiant, $regle, $contexte),
                RegleRecompense::TYPE_ETOILE => $this->attribuerEtoiles($etudiant, $regle),
                default => null,
            };

            return $attribution;
        }, 3);
    }

    private function attribuerBadge(Utilisateur $etudiant, RegleRecompense $regle, array $contexte): void
    {
        $badge = Badge::where('codeBadge', $regle->codeRecompense)->where('actif', true)->first();
        if (! $badge) {
            Log::warning('Récompense badge ignorée : badge absent ou inactif.', [
                'codeBadge' => $regle->codeRecompense,
                'idUtilisateur' => $etudiant->idUtilisateur,
            ]);
            return;
        }

        ObtentionBadge::firstOrCreate(
            ['idUtilisateur' => $etudiant->idUtilisateur, 'idBadge' => $badge->idBadge],
            ['dateObtention' => now(), 'contexteObtention' => $contexte]
        );
    }

    private function attribuerEtoiles(Utilisateur $etudiant, RegleRecompense $regle): void
    {
        $montant = max(1, (int) ($regle->montantEtoiles ?? 1));
        $this->starService->crediterEtoiles($etudiant, $montant, 'Récompense : '.$regle->nomRegleRecompense);
    }

    private function normaliser(array $data, ?RegleRecompense $regle = null): array
    {
        $type = $data['typeRecompense'] ?? $regle?->typeRecompense;
        $condition = $data['conditionType'] ?? $regle?->conditionType;

        if ($type === RegleRecompense::TYPE_BADGE && empty($data['codeRecompense'] ?? $regle?->codeRecompense)) {
            throw new UnprocessableEntityHttpException('Une récompense de type BADGE exige un codeRecompense.');
        }
        if ($type === RegleRecompense::TYPE_ETOILE && (int) ($data['montantEtoiles'] ?? $regle?->montantEtoiles ?? 0) < 1) {
            throw new UnprocessableEntityHttpException('Une récompense de type ETOILE exige un montantEtoiles positif.');
        }
        if ($condition === RegleRecompense::CONDITION_SCORE_MIN
            && ! array_key_exists('conditionScoreMin', $data)
            && $regle?->conditionScoreMin === null) {
            throw new UnprocessableEntityHttpException('La condition SCORE_MIN exige conditionScoreMin.');
        }

        return [
            'codeRegleRecompense' => isset($data['codeRegleRecompense']) ? strtoupper(trim((string) $data['codeRegleRecompense'])) : $regle?->codeRegleRecompense,
            'nomRegleRecompense' => $data['nomRegleRecompense'] ?? $regle?->nomRegleRecompense,
            'typeRecompense' => $type,
            'codeRecompense' => array_key_exists('codeRecompense', $data) ? $data['codeRecompense'] : $regle?->codeRecompense,
            'montantEtoiles' => array_key_exists('montantEtoiles', $data) ? $data['montantEtoiles'] : $regle?->montantEtoiles,
            'conditionType' => $condition,
            'conditionIdSalle' => array_key_exists('conditionIdSalle', $data) ? $data['conditionIdSalle'] : $regle?->conditionIdSalle,
            'conditionIdDefi' => array_key_exists('conditionIdDefi', $data) ? $data['conditionIdDefi'] : $regle?->conditionIdDefi,
            'conditionIdChapitre' => array_key_exists('conditionIdChapitre', $data) ? $data['conditionIdChapitre'] : $regle?->conditionIdChapitre,
            'conditionScoreMin' => array_key_exists('conditionScoreMin', $data) ? $data['conditionScoreMin'] : $regle?->conditionScoreMin,
            'actif' => array_key_exists('actif', $data) ? (bool) $data['actif'] : ($regle?->actif ?? true),
        ];
    }
}
