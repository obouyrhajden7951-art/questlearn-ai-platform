<?php

namespace App\Services;

use App\Models\Defi;
use App\Models\SalleJeu;
use App\Models\Utilisateur;
use App\Exceptions\DefiAlreadyExistsException;
use App\Exceptions\DefiValidationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class DefiService
{
    /**
     * Valider la cohérence du schéma de configuration JSON selon le type de défi.
     */
    public function validateConfigurationSchema(string $typeDefi, mixed $config): array
    {
        if (is_string($config)) {
            $decoded = json_decode($config, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                throw new DefiValidationException("Le champ contenuConfiguration doit contenir un JSON valide.");
            }
            $config = $decoded;
        }

        if (!is_array($config) || ($config !== [] && array_is_list($config))) {
            throw new DefiValidationException("La configuration du défi doit être un objet JSON valide.");
        }

        // Valider selon le type de défi
        switch ($typeDefi) {
            case Defi::TYPE_QCM:
                break;
            case Defi::TYPE_VRAI_FAUX:
                if (isset($config['affirmations']) && !is_array($config['affirmations'])) {
                    throw new DefiValidationException("La configuration d'un défi VRAI_FAUX doit contenir un tableau d'affirmations.");
                }
                break;
            case Defi::TYPE_OUVERT:
                if (isset($config['criteres']) && !is_array($config['criteres'])) {
                    throw new DefiValidationException("La configuration d'un défi OUVERT doit contenir des critères explicites de correction.");
                }
                break;
            case Defi::TYPE_ASSOCIATION:
                if (isset($config['paires']) && !is_array($config['paires'])) {
                    throw new DefiValidationException("La configuration d'un défi ASSOCIATION doit comporter une liste de paires.");
                }
                break;
            case Defi::TYPE_VIDEO_INTERACTIVE:
                if (empty($config['urlVideo']) && empty($config['cheminVideo']) && empty($config['pointsInteraction']) && empty($config['idRessourceVideo'])) {
                    throw new DefiValidationException("La configuration d'un défi VIDEO_INTERACTIVE doit spécifier des points d'interaction ou une vidéo.");
                }
                break;
            case Defi::TYPE_GLISSER_DEPOSER:
                if (isset($config['zones']) && !is_array($config['zones'])) {
                    throw new DefiValidationException("La configuration d'un défi GLISSER_DEPOSER doit comporter des zones de dépôt.");
                }
                break;
            case Defi::TYPE_DEBUG:
                if (isset($config['codeInitial']) && !is_string($config['codeInitial'])) {
                    throw new DefiValidationException("La configuration d'un défi DEBUG doit comporter le code source initial.");
                }
                break;
            case Defi::TYPE_ENIGME:
                break;
        }

        return $config;
    }

    /**
     * Créer un nouveau défi associé à une salle de jeu.
     */
    public function createDefi(array $data): Defi
    {
        $idSalle = (int) $data['idSalle'];

        // Vérifier que la salle existe
        $salle = SalleJeu::find($idSalle);
        if (!$salle) {
            throw new NotFoundHttpException("La salle de jeu spécifiée n'existe pas.");
        }

        if (!empty($data['idAnalyse']) && ! DB::table('analyse_ia')->where('idAnalyse', $data['idAnalyse'])->exists()) {
            throw new UnprocessableEntityHttpException("L'analyse IA spécifiée n'existe pas.");
        }

        // Vérifier contrainte d'unicité uq_defi_salle_type (un défi de chaque type par salle)
        if (Defi::where('idSalle', $idSalle)->where('typeDefi', $data['typeDefi'])->exists()) {
            throw new DefiAlreadyExistsException("Cette salle de jeu possède déjà un défi de type {$data['typeDefi']}.");
        }

        // Valider scoreMinimum (0 <= score <= 10)
        $scoreMin = isset($data['scoreMinimum']) ? (float) $data['scoreMinimum'] : 5.00;
        if ($scoreMin < 0 || $scoreMin > 10) {
            throw new UnprocessableEntityHttpException("Le score minimum doit être compris entre 0 et 10.");
        }

        // Valider JSON
        $typeDefi = $data['typeDefi'];
        $config = $this->validateConfigurationSchema($typeDefi, $data['contenuConfiguration']);

        $ordreDefi = isset($data['ordreDefi'])
            ? (int) $data['ordreDefi']
            : ((int) Defi::where('idSalle', $idSalle)->max('ordreDefi')) + 1;
        if ($ordreDefi < 1) {
            throw new UnprocessableEntityHttpException("L'ordre du défi doit être supérieur ou égal à 1.");
        }

        return Defi::create([
            'idSalle' => $idSalle,
            'ordreDefi' => $ordreDefi,
            'estObligatoire' => array_key_exists('estObligatoire', $data) ? (bool) $data['estObligatoire'] : true,
            'estCollaboratif' => (bool) ($data['estCollaboratif'] ?? false),
            'tailleEquipeMax' => $data['tailleEquipeMax'] ?? null,
            'cleRequiseCode' => $data['cleRequiseCode'] ?? null,
            'idUtilisateurValidateur' => null,
            'idAnalyse' => $data['idAnalyse'] ?? null,
            'titreDefi' => $data['titreDefi'],
            'consigne' => $data['consigne'],
            'typeDefi' => $typeDefi,
            'contenuConfiguration' => $config,
            'scoreMinimum' => $scoreMin,
            'statutValidation' => Defi::STATUT_A_VALIDER,
            'dateGeneration' => now(),
            'dateValidation' => null,
            'niveauDifficulte' => $data['niveauDifficulte'] ?? 'INTERMEDIAIRE',
            'dureeIndicativeMinutes' => (int) ($data['dureeIndicativeMinutes'] ?? 10),
            'explicationPedagogique' => $data['explicationPedagogique'] ?? null,
            'objectifsLies' => $data['objectifsLies'] ?? null,
            'versionDefi' => (int) ($data['versionDefi'] ?? 1),
            'sourceGeneration' => $data['sourceGeneration'] ?? 'MANUEL',
        ])->load(['salle.chapitre']);
    }

    /**
     * Liste paginée des défis avec filtres.
     */
    public function getDefisList(array $filters = []): LengthAwarePaginator
    {
        $query = Defi::with(['salle.chapitre', 'validateur:idUtilisateur,nomUtilisateur,prenomUtilisateur']);

        if (!empty($filters['idSalle'])) {
            $query->where('idSalle', $filters['idSalle']);
        }

        if (!empty($filters['typeDefi'])) {
            $query->where('typeDefi', $filters['typeDefi']);
        }

        if (!empty($filters['statutValidation'])) {
            $query->where('statutValidation', $filters['statutValidation']);
        }

        if (!empty($filters['recherche'])) {
            $term = '%' . $filters['recherche'] . '%';
            $query->where(function ($q) use ($term) {
                $q->where('titreDefi', 'like', $term)
                  ->orWhere('consigne', 'like', $term);
            });
        }

        $perPage = isset($filters['per_page']) ? (int) $filters['per_page'] : 15;
        if (! empty($filters['idSalle'])) {
            return $query->orderBy('ordreDefi')->orderBy('idDefi')->paginate($perPage);
        }

        return $query->orderBy('idDefi', 'desc')->paginate($perPage);
    }

    /**
     * Détails complets d'un défi (questions, options, indices).
     */
    public function getDefiDetails(int $idDefi): Defi
    {
        $defi = Defi::with([
            'salle.chapitre.cours',
            'validateur:idUtilisateur,nomUtilisateur,prenomUtilisateur',
            'questions' => function ($q) {
                $q->orderBy('ordreQuestionDefi', 'asc')->with('options');
            },
            'indices' => function ($q) {
                $q->orderBy('ordreIndice', 'asc');
            }
        ])->find($idDefi);

        if (!$defi) {
            throw new NotFoundHttpException("Défi non trouvé.");
        }

        return $defi;
    }

    /**
     * Mettre à jour un défi.
     * Si le défi était refusé ou déjà validé, modifier le défi le repasse en statut 'A_VALIDER' pour revalidation.
     */
    public function updateDefi(int $idDefi, array $data): Defi
    {
        return DB::transaction(function () use ($idDefi, $data): Defi {
            $defi = $this->verifierAbsenceHistoriquePourModification($idDefi);
            $typeDefi = $data['typeDefi'] ?? $defi->typeDefi;
            $configuration = $data['contenuConfiguration'] ?? $defi->contenuConfiguration;
            $defi->contenuConfiguration = $this->validateConfigurationSchema($typeDefi, $configuration);

            $idSalle = (int) ($data['idSalle'] ?? $defi->idSalle);
            if ($idSalle !== (int) $defi->idSalle || $typeDefi !== $defi->typeDefi) {
                if (! SalleJeu::find($idSalle)) {
                    throw new NotFoundHttpException('La salle de jeu spécifiée n’existe pas.');
                }
                if (Defi::where('idSalle', $idSalle)->where('typeDefi', $typeDefi)->where('idDefi', '!=', $idDefi)->exists()) {
                    throw new DefiAlreadyExistsException("Cette salle de jeu possède déjà un défi de type {$typeDefi}.");
                }
                $defi->idSalle = $idSalle;
            }

            if (isset($data['scoreMinimum'])) {
                $scoreMin = (float) $data['scoreMinimum'];
                if ($scoreMin < 0 || $scoreMin > 10) {
                    throw new UnprocessableEntityHttpException("Le score minimum doit être compris entre 0 et 10.");
                }
                $defi->scoreMinimum = $scoreMin;
            }
            if (isset($data['titreDefi'])) {
                $defi->titreDefi = $data['titreDefi'];
            }
            if (isset($data['consigne'])) {
                $defi->consigne = $data['consigne'];
            }
            if (array_key_exists('niveauDifficulte', $data)) {
                $defi->niveauDifficulte = $data['niveauDifficulte'];
            }
            if (array_key_exists('dureeIndicativeMinutes', $data)) {
                $defi->dureeIndicativeMinutes = (int) $data['dureeIndicativeMinutes'];
            }
            if (array_key_exists('explicationPedagogique', $data)) {
                $defi->explicationPedagogique = $data['explicationPedagogique'];
            }
            if (array_key_exists('objectifsLies', $data)) {
                $defi->objectifsLies = $data['objectifsLies'];
            }
            foreach (['ordreDefi', 'estObligatoire', 'estCollaboratif', 'tailleEquipeMax', 'cleRequiseCode'] as $champExtension) {
                if (array_key_exists($champExtension, $data)) {
                    $defi->{$champExtension} = $data[$champExtension];
                }
            }
            if (isset($data['ordreDefi']) && (int) $data['ordreDefi'] < 1) {
                throw new UnprocessableEntityHttpException("L'ordre du défi doit être supérieur ou égal à 1.");
            }
            $defi->versionDefi = max(1, (int) $defi->versionDefi) + 1;

            $defi->typeDefi = $typeDefi;
            if ($defi->statutValidation !== Defi::STATUT_A_VALIDER) {
                $defi->statutValidation = Defi::STATUT_A_VALIDER;
                $defi->idUtilisateurValidateur = null;
                $defi->dateValidation = null;
            }
            $defi->save();

            return $defi->fresh(['salle.chapitre', 'questions.options', 'indices']);
        }, 3);
    }

    /**
     * Réordonne les défis d'une salle (liste complète des IDs dans l'ordre voulu).
     *
     * @param  list<int>  $idsDefis
     * @return \Illuminate\Database\Eloquent\Collection<int, Defi>
     */
    public function reordonnerDefis(int $idSalle, array $idsDefis): \Illuminate\Database\Eloquent\Collection
    {
        return DB::transaction(function () use ($idSalle, $idsDefis): \Illuminate\Database\Eloquent\Collection {
            $salle = SalleJeu::whereKey($idSalle)->lockForUpdate()->first();
            if (! $salle) {
                throw new NotFoundHttpException('Salle de jeu non trouvée.');
            }

            $defis = Defi::where('idSalle', $idSalle)->lockForUpdate()->get()->keyBy('idDefi');
            $ids = array_values(array_map('intval', $idsDefis));

            if ($defis->isEmpty()
                || count($ids) !== $defis->count()
                || count(array_unique($ids)) !== count($ids)
                || array_diff($ids, $defis->keys()->all()) !== []) {
                throw new UnprocessableEntityHttpException(
                    'La liste d’ordre doit contenir exactement une fois chaque défi de la salle.'
                );
            }

            if (DB::table('tentative')->whereIn('idDefi', $defis->keys()->all())->exists()) {
                throw new ConflictHttpException(
                    'Impossible de réordonner les défis : des tentatives étudiantes existent déjà pour cette salle.'
                );
            }

            foreach ($ids as $index => $idDefi) {
                $defis[$idDefi]->ordreDefi = $index + 1;
                $defis[$idDefi]->save();
            }

            return Defi::where('idSalle', $idSalle)->orderBy('ordreDefi')->orderBy('idDefi')->get();
        }, 3);
    }

    /** Verrouille le défi et interdit toute réécriture après le début de son historique. */
    public function verifierAbsenceHistoriquePourModification(int $idDefi): Defi
    {
        $defi = Defi::whereKey($idDefi)->lockForUpdate()->first();
        if (!$defi) {
            throw new NotFoundHttpException('Défi non trouvé.');
        }
        if (DB::table('tentative')->where('idDefi', $idDefi)->exists()) {
            throw new ConflictHttpException('Le contenu de ce défi ne peut pas être modifié car des tentatives historiques existent.');
        }

        return $defi;
    }

    public function retirerDefi(int $idDefi, Utilisateur $admin): Defi
    {
        $this->verifierAdministrateurActif($admin);

        return DB::transaction(function () use ($idDefi): Defi {
            $defi = Defi::whereKey($idDefi)->lockForUpdate()->first();
            if (!$defi) {
                throw new NotFoundHttpException('Défi non trouvé.');
            }
            if (!$defi->isRetire()) {
                $defi->dateRetrait = now();
                $defi->save();
            }

            return $defi->fresh(['salle.chapitre', 'validateur']);
        }, 3);
    }

    public function restaurerDefi(int $idDefi, Utilisateur $admin): Defi
    {
        $this->verifierAdministrateurActif($admin);

        return DB::transaction(function () use ($idDefi): Defi {
            $defi = Defi::whereKey($idDefi)->lockForUpdate()->first();
            if (!$defi) {
                throw new NotFoundHttpException('Défi non trouvé.');
            }
            if ($defi->isRetire()) {
                $defi->dateRetrait = null;
                $defi->save();
            }

            return $defi->fresh(['salle.chapitre', 'validateur']);
        }, 3);
    }

    private function verifierAdministrateurActif(Utilisateur $admin): void
    {
        if (!$admin->isAdmin() || !$admin->isActive()) {
            throw new AccessDeniedHttpException('Un administrateur actif est requis.');
        }
    }

    /**
     * Supprimer un défi.
     */
    public function deleteDefi(int $idDefi): void
    {
        $defi = Defi::find($idDefi);
        if (!$defi) {
            throw new NotFoundHttpException("Défi non trouvé.");
        }

        DB::transaction(function () use ($defi) {
            if (DB::table('tentative')->where('idDefi', $defi->idDefi)->exists()
                || DB::table('notification_admin')->where('idDefi', $defi->idDefi)->exists()) {
                throw new ConflictHttpException('Ce défi possède un historique ou des notifications et ne peut pas être supprimé.');
            }

            $questionIds = DB::table('question_defi')->where('idDefi', $defi->idDefi)->pluck('idQuestion');
            DB::table('option_reponse')->whereIn('idQuestion', $questionIds)->delete();
            DB::table('question_defi')->where('idDefi', $defi->idDefi)->delete();
            DB::table('indice')->where('idDefi', $defi->idDefi)->delete();
            $defi->delete();
        });
    }

    /**
     * Valider ou refuser un défi par un ADMIN (reproduit la procédure SQL sp_valider_defi).
     */
    public function validerDefi(int $idDefi, Utilisateur $admin, string $decision): Defi
    {
        if ($admin->role !== 'ADMIN') {
            throw new UnprocessableEntityHttpException("Seul un ADMIN peut valider ou refuser un défi.");
        }

        if (!in_array($decision, [Defi::STATUT_VALIDE, Defi::STATUT_REFUSE], true)) {
            throw new UnprocessableEntityHttpException("Décision de validation invalide (attendu: VALIDE ou REFUSE).");
        }

        $defi = Defi::find($idDefi);
        if (!$defi) {
            throw new NotFoundHttpException("Défi non trouvé.");
        }

        if ($decision === Defi::STATUT_VALIDE) {
            $this->assertReadyForValidation($defi);
        }

        // Si la base supporte la procédure stockée, on peut l'appeler ou exécuter la mise à jour directe équivalente
        DB::transaction(function () use ($defi, $admin, $decision) {
            $defi->statutValidation = $decision;
            $defi->idUtilisateurValidateur = $admin->idUtilisateur;
            $defi->dateValidation = now();
            $defi->save();
        });

        return $defi->fresh(['salle.chapitre', 'validateur']);
    }

    /** Move an approved or rejected challenge back to review after content edits. */
    public function markPendingValidation(int $idDefi): void
    {
        $defi = Defi::find($idDefi);
        if ($defi && $defi->statutValidation !== Defi::STATUT_A_VALIDER) {
            $defi->update([
                'statutValidation' => Defi::STATUT_A_VALIDER,
                'idUtilisateurValidateur' => null,
                'dateValidation' => null,
            ]);
        }
    }

    private function assertReadyForValidation(Defi $defi): void
    {
        $questions = $defi->questions()->with('options')->get();
        if ($questions->isEmpty()) {
            throw new DefiValidationException('Un défi doit contenir au moins une question avant validation.');
        }

        if ($defi->typeDefi === Defi::TYPE_QCM
            && $questions->contains(fn ($question) => $question->typeQuestionDefi !== \App\Models\QuestionDefi::TYPE_QCM)) {
            throw new DefiValidationException('Un défi QCM doit contenir uniquement des questions de type QCM.');
        }

        foreach ($questions as $question) {
            if ($question->typeQuestionDefi !== \App\Models\QuestionDefi::TYPE_QCM) {
                continue;
            }

            $optionCount = $question->options->count();
            $correctCount = $question->options->where('estCorrecteOptionReponse', true)->count();
            if ($optionCount < 2 || $correctCount !== 1) {
                throw new DefiValidationException('Chaque question QCM doit avoir au moins deux options et exactement une option correcte.');
            }
        }
    }
}
