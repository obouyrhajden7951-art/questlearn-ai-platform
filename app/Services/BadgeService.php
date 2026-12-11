<?php

namespace App\Services;

use App\Models\AppartenanceGroupe;
use App\Models\Badge;
use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\ObtentionBadge;
use App\Models\ProgressionEtudiant;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use App\Models\UtilisationIndice;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class BadgeService
{
    public const PREMIER_DEFI = 'PREMIER_DEFI';
    public const PREMIERE_SALLE = 'PREMIERE_SALLE';
    public const CINQ_DEFIS = 'CINQ_DEFIS';
    public const DIX_DEFIS = 'DIX_DEFIS';
    public const SANS_INDICE = 'SANS_INDICE';
    public const PARCOURS_TERMINE = 'PARCOURS_TERMINE';
    public const PROGRESSION_REMARQUABLE = 'PROGRESSION_REMARQUABLE';

    private const CODES = [
        self::PREMIER_DEFI,
        self::PREMIERE_SALLE,
        self::CINQ_DEFIS,
        self::DIX_DEFIS,
        self::SANS_INDICE,
        self::PARCOURS_TERMINE,
        self::PROGRESSION_REMARQUABLE,
    ];

    /**
     * Réévalue les conditions en base et attribue les badges actifs obtenus.
     * Aucun code de badge n'est accepté depuis l'appelant.
     *
     * @return array{attribues: Collection<int, Badge>, dejaObtenus: Collection<int, Badge>, indisponibles: array<int, string>}
     */
    public function verifierEtAttribuer(Utilisateur $etudiant): array
    {
        return DB::transaction(function () use ($etudiant): array {
            $etudiantVerrouille = Utilisateur::whereKey($etudiant->idUtilisateur)
                ->where('role', Utilisateur::ROLE_ETUDIANT)
                ->lockForUpdate()
                ->first();

            if (! $etudiantVerrouille) {
                throw new NotFoundHttpException('Étudiant introuvable.');
            }

            $conditions = $this->conditionsSatisfaites($etudiantVerrouille);
            $badges = Badge::whereIn('codeBadge', self::CODES)->lockForUpdate()->get()->keyBy('codeBadge');
            $dejaObtenus = ObtentionBadge::where('idUtilisateur', $etudiantVerrouille->idUtilisateur)
                ->with('badge')
                ->get()
                ->map(fn (ObtentionBadge $obtention): ?Badge => $obtention->badge)
                ->filter()
                ->values();
            $dejaObtenusIds = $dejaObtenus->modelKeys();
            $attribues = new Collection();
            $indisponibles = [];

            foreach ($conditions as $code => $contexte) {
                $badge = $badges->get($code);
                if (! $badge || ! $badge->actif) {
                    $indisponibles[] = $code;
                    Log::warning('Badge obtenu non attribué : entrée de catalogue absente ou inactive.', [
                        'codeBadge' => $code,
                        'idUtilisateur' => $etudiantVerrouille->idUtilisateur,
                        'reason' => $badge ? 'inactive' : 'missing',
                    ]);
                    continue;
                }

                if (in_array($badge->idBadge, $dejaObtenusIds, true)) {
                    continue;
                }

                try {
                    $obtention = ObtentionBadge::create([
                        'idUtilisateur' => $etudiantVerrouille->idUtilisateur,
                        'idBadge' => $badge->idBadge,
                        'dateObtention' => now(),
                        'contexteObtention' => $contexte,
                    ]);
                    $attribues->push($badge);
                    $dejaObtenusIds[] = $badge->idBadge;
                } catch (QueryException $exception) {
                    if (! $this->estDoublonObtention($exception)) {
                        throw $exception;
                    }

                    $obtentionExistante = ObtentionBadge::where('idUtilisateur', $etudiantVerrouille->idUtilisateur)
                        ->where('idBadge', $badge->idBadge)
                        ->with('badge')
                        ->first();
                    if (! $obtentionExistante) {
                        throw $exception;
                    }

                    $dejaObtenus->push($obtentionExistante->badge);
                    $dejaObtenusIds[] = $badge->idBadge;
                }
            }

            return [
                'attribues' => $attribues->unique('idBadge')->values(),
                'dejaObtenus' => $dejaObtenus->unique('idBadge')->values(),
                'indisponibles' => array_values(array_unique($indisponibles)),
            ];
        }, 3);
    }

    /** Le calcul des badges reste une conséquence non bloquante d'un événement métier validé. */
    public function verifierEtAttribuerSansBloquer(Utilisateur $etudiant): ?array
    {
        try {
            return $this->verifierEtAttribuer($etudiant);
        } catch (Throwable $exception) {
            Log::error('La vérification des badges a échoué après un événement métier validé.', [
                'idUtilisateur' => $etudiant->idUtilisateur,
                'exception' => $exception::class,
            ]);

            return null;
        }
    }

    /** @return array<string, array<string, mixed>> Conditions satisfaites et contexte informatif. */
    private function conditionsSatisfaites(Utilisateur $etudiant): array
    {
        $tentativesReussiesValidees = $this->tentativesReussiesValidees($etudiant->idUtilisateur);
        $defisDistinctsReussis = $tentativesReussiesValidees->pluck('idDefi')->unique()->values();
        $conditions = [];

        if ($tentativesReussiesValidees->isNotEmpty()) {
            $conditions[self::PREMIER_DEFI] = ['idTentative' => (int) $tentativesReussiesValidees->first()->idTentative];
        }

        $premiereSalle = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('statutProgressionEtudiant', ProgressionEtudiant::STATUT_TERMINEE)
            ->orderBy('dateCompletion')
            ->orderBy('idProgression')
            ->first();
        if ($premiereSalle) {
            $conditions[self::PREMIERE_SALLE] = ['idProgression' => (int) $premiereSalle->idProgression];
        }

        if ($defisDistinctsReussis->count() >= 5) {
            $conditions[self::CINQ_DEFIS] = ['nombreDefisDistincts' => (int) $defisDistinctsReussis->count()];
        }
        if ($defisDistinctsReussis->count() >= 10) {
            $conditions[self::DIX_DEFIS] = ['nombreDefisDistincts' => (int) $defisDistinctsReussis->count()];
        }

        $reussiteSansIndice = $tentativesReussiesValidees->first(fn (Tentative $tentative): bool => ! UtilisationIndice::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('idTentative', $tentative->idTentative)
            ->exists());
        if ($reussiteSansIndice) {
            $conditions[self::SANS_INDICE] = ['idTentative' => (int) $reussiteSansIndice->idTentative];
        }

        $parcoursTermine = $this->premierParcoursTermine($etudiant);
        if ($parcoursTermine !== null) {
            $conditions[self::PARCOURS_TERMINE] = ['idParcours' => $parcoursTermine];
        }

        $serieRemarquable = $this->serieRemarquable($etudiant->idUtilisateur);
        if ($serieRemarquable !== []) {
            $conditions[self::PROGRESSION_REMARQUABLE] = ['idTentatives' => $serieRemarquable];
        }

        return $conditions;
    }

    /** @return Collection<int, Tentative> */
    private function tentativesReussiesValidees(int $idUtilisateur): Collection
    {
        return Tentative::where('idUtilisateur', $idUtilisateur)
            ->where('statutTentative', Tentative::STATUT_REUSSIE)
            ->whereHas('defi', fn ($query) => $query->where('statutValidation', Defi::STATUT_VALIDE))
            ->orderBy('dateFinTentative')
            ->orderBy('idTentative')
            ->get();
    }

    private function premierParcoursTermine(Utilisateur $etudiant): ?int
    {
        return $this->getParcoursTermines($etudiant)[0] ?? null;
    }

    /** Liste les parcours terminés de l'étudiant sans attribuer de badge. */
    public function getParcoursTermines(Utilisateur $etudiant): array
    {
        $etudiant = Utilisateur::whereKey($etudiant->idUtilisateur)
            ->where('role', Utilisateur::ROLE_ETUDIANT)
            ->first();
        if (! $etudiant) {
            throw new NotFoundHttpException('Étudiant introuvable.');
        }

        $parcoursIds = AppartenanceGroupe::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('statutAppartenanceGroupe', AppartenanceGroupe::STATUT_ACTIF)
            ->with('groupe:idGroupe,idParcours')
            ->get()
            ->pluck('groupe.idParcours')
            ->filter()
            ->unique()
            ->map(fn ($id): int => (int) $id);

        $termines = [];
        foreach ($parcoursIds as $idParcours) {
            $etapes = EtapeParcours::where('idParcours', $idParcours)
                ->with('salle:idSalle,typeSalle')
                ->orderBy('ordreEtapeParcours')
                ->get();
            if ($etapes->isEmpty()) {
                continue;
            }

            $toutesEtapesTerminees = true;
            foreach ($etapes as $etape) {
                $progressionTerminee = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
                    ->where('idSalle', $etape->idSalle)
                    ->where('statutProgressionEtudiant', ProgressionEtudiant::STATUT_TERMINEE)
                    ->exists();
                if (! $progressionTerminee) {
                    $toutesEtapesTerminees = false;
                    break;
                }

                if ($etape->salle?->typeSalle === SalleJeu::TYPE_TEST_FINAL) {
                    $testFinalReussi = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
                        ->where('statutTentative', Tentative::STATUT_REUSSIE)
                        ->whereHas('defi', fn ($query) => $query
                            ->where('idSalle', $etape->idSalle)
                            ->where('statutValidation', Defi::STATUT_VALIDE))
                        ->exists();
                    if (! $testFinalReussi) {
                        $toutesEtapesTerminees = false;
                        break;
                    }
                }
            }

            if ($toutesEtapesTerminees) {
                $termines[] = (int) $idParcours;
            }
        }

        return array_values(array_unique($termines));
    }

    /** @return array<int, int> IDs des cinq tentatives de la série admissible la plus récente. */
    private function serieRemarquable(int $idUtilisateur): array
    {
        $tentatives = Tentative::where('idUtilisateur', $idUtilisateur)
            ->whereNotNull('dateFinTentative')
            ->orderBy('dateFinTentative')
            ->orderBy('idTentative')
            ->get();
        $serie = [];
        $defisDeLaSerie = [];

        foreach ($tentatives as $tentative) {
            if ($tentative->statutTentative !== Tentative::STATUT_REUSSIE
                || ! $tentative->defi
                || $tentative->defi->statutValidation !== Defi::STATUT_VALIDE
                || (float) $tentative->scoreTentative < 8
                || isset($defisDeLaSerie[$tentative->idDefi])
                || UtilisationIndice::where('idUtilisateur', $idUtilisateur)
                    ->where('idTentative', $tentative->idTentative)
                    ->exists()) {
                $serie = [];
                $defisDeLaSerie = [];
                continue;
            }

            $premiereTentativeDuDefi = ! Tentative::where('idUtilisateur', $idUtilisateur)
                ->where('idDefi', $tentative->idDefi)
                ->where(function ($query) use ($tentative): void {
                    $query->where('dateDebutTentative', '<', $tentative->dateDebutTentative)
                        ->orWhere(function ($sameStart) use ($tentative): void {
                            $sameStart->where('dateDebutTentative', $tentative->dateDebutTentative)
                                ->where('idTentative', '<', $tentative->idTentative);
                        });
                })
                ->exists();
            if (! $premiereTentativeDuDefi) {
                $serie = [];
                $defisDeLaSerie = [];
                continue;
            }

            $serie[] = (int) $tentative->idTentative;
            $defisDeLaSerie[$tentative->idDefi] = true;
            if (count($serie) > 5) {
                array_shift($serie);
            }
            if (count($serie) >= 5) {
                return $serie;
            }
        }

        return [];
    }

    private function estDoublonObtention(QueryException $exception): bool
    {
        $errorInfo = $exception->errorInfo ?? [];
        $driverCode = (int) ($errorInfo[1] ?? 0);
        $message = strtolower($exception->getMessage());

        if ($driverCode === 1062) {
            return str_contains($message, 'uq_obtention_badge_utilisateur_badge');
        }

        return $driverCode === 19
            && str_contains($message, 'unique constraint failed: obtention_badge.idutilisateur, obtention_badge.idbadge');
    }
}
