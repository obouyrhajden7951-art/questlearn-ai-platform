<?php

namespace App\Services;

use App\Exceptions\DefiNotAccessibleException;
use App\Exceptions\InvalidOptionException;
use App\Exceptions\SalleVerrouilleeException;
use App\Exceptions\TentativeClosedException;
use App\Models\DecisionAdmin;
use App\Models\Defi;
use App\Models\OptionReponse;
use App\Models\ProgressionEtudiant;
use App\Models\QuestionDefi;
use App\Models\ReponseEtudiant;
use App\Models\Tentative;
use App\Models\UtilisationIndice;
use App\Models\Utilisateur;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class TentativeService
{
    public function __construct(
        protected DefiCorrectionService $correctionService,
        protected EtudiantDefiService $etudiantDefiService,
        protected NotificationService $notificationService,
        protected StarService $starService,
        protected ProgressionService $progressionService,
        protected XPService $xpService,
        protected BadgeService $badgeService,
    ) {}

    /** Démarrer ou reprendre une tentative, en respectant les règles du schéma. */
    public function demarrerTentative(Utilisateur $etudiant, int $idDefi): Tentative
    {
        return DB::transaction(function () use ($etudiant, $idDefi): Tentative {
            // Le défi sert de verrou commun pour sérialiser les démarrages MySQL.
            $defi = Defi::where('idDefi', $idDefi)->lockForUpdate()->first();
            if (!$defi) {
                throw new NotFoundHttpException('Défi introuvable.');
            }
            if (!$defi->isValide()) {
                throw new DefiNotAccessibleException("Ce défi n'a pas encore été validé par l'administration.");
            }
            if (!in_array($defi->typeDefi, [
                Defi::TYPE_QCM,
                Defi::TYPE_VRAI_FAUX,
                Defi::TYPE_OUVERT,
                Defi::TYPE_ASSOCIATION,
                Defi::TYPE_VIDEO_INTERACTIVE,
                Defi::TYPE_DEBUG,
                Defi::TYPE_ENIGME,
                Defi::TYPE_AUTRE,
            ], true)) {
                throw new UnprocessableEntityHttpException('Ce type de défi ne peut pas encore recevoir de tentative.');
            }
            $sallesAutorisees = $this->etudiantDefiService->getSallesAutoriseesIds($etudiant);
            if (!in_array((int) $defi->idSalle, $sallesAutorisees, true)) {
                throw new DefiNotAccessibleException("Ce défi n'appartient pas au parcours de votre groupe actif.");
            }

            // Une tentative appartenant à l'étudiant peut être reprise après le retrait.
            $tentativeEnCours = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idDefi', $defi->idDefi)
                ->where('statutTentative', Tentative::STATUT_EN_COURS)
                ->lockForUpdate()
                ->first();
            if ($tentativeEnCours) {
                return $tentativeEnCours->load(['defi.questions.options', 'reponses']);
            }
            if ($defi->isRetire()) {
                throw new DefiNotAccessibleException('Un défi retiré ne peut pas démarrer une nouvelle tentative.');
            }

            if ($defi->salle) {
                app(ParcoursPedagogiqueService::class)->assertSalleChapitreAccessible($etudiant, $defi->salle);
            }

            // Un défi peut lui-même exiger une clé de jeu.
            app(CleService::class)->assertDefiAccessible($etudiant, $defi);

            // Déblocage séquentiel configurable : les défis obligatoires précédents
            // doivent être réussis avant de commencer celui-ci.
            app(DefiOrdreService::class)->assertDefiAccessible($etudiant, $defi);

            // Un défi collaboratif exige une équipe active avant toute tentative.
            $idEquipe = null;
            if ($defi->estCollaboratif) {
                $equipe = app(EquipeService::class)->equipeActivePourDefi($etudiant, (int) $defi->idDefi);
                if (! $equipe) {
                    throw new UnprocessableEntityHttpException(
                        'Rejoignez ou créez une équipe avant de commencer ce défi collaboratif.'
                    );
                }
                $idEquipe = (int) $equipe->idEquipe;
            }

            $progression = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idSalle', $defi->idSalle)
                ->lockForUpdate()
                ->first();
            if (!$progression || !in_array($progression->statutProgressionEtudiant, [
                ProgressionEtudiant::STATUT_DEBLOQUEE,
                ProgressionEtudiant::STATUT_EN_COURS,
            ], true)) {
                throw new SalleVerrouilleeException('La salle associée à ce défi n’est pas jouable.');
            }
            if (!$defi->questions()->exists()) {
                throw new UnprocessableEntityHttpException('Ce défi ne contient aucune question exploitable.');
            }

            if (Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idDefi', $defi->idDefi)
                ->where('statutTentative', Tentative::STATUT_REUSSIE)
                ->exists()) {
                throw new DefiNotAccessibleException('Ce défi a déjà été réussi et ne peut plus être rejoué.');
            }

            $echecs = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idDefi', $defi->idDefi)
                ->where('statutTentative', Tentative::STATUT_ECHOUEE)
                ->count();
            $decisions = DecisionAdmin::where('idUtilisateurEtudiant', $etudiant->idUtilisateur)
                ->where('idSalle', $defi->idSalle)
                ->where('typeDecision', DecisionAdmin::TYPE_NOUVELLE_TENTATIVE)
                ->count();
            $echecsAutorises = 3 + (3 * $decisions);
            if ($echecs >= $echecsAutorises) {
                throw new DefiNotAccessibleException('Le nombre de tentatives échouées autorisé est atteint. Une décision administrative est nécessaire.');
            }

            return Tentative::create([
                'idUtilisateur' => $etudiant->idUtilisateur,
                'idDefi' => $defi->idDefi,
                'dateDebutTentative' => now(),
                'dateFinTentative' => null,
                'pointsTotal' => 0,
                'nbEssais' => 0,
                'scoreTentative' => 0,
                'statutTentative' => Tentative::STATUT_EN_COURS,
                'idEquipe' => $idEquipe,
            ])->load(['defi.questions.options', 'reponses']);
        }, 3);
    }

    /** Enregistrer une réponse QCM et calculer côté serveur numéro d'essai et points. */
    public function enregistrerReponse(
        Utilisateur $etudiant,
        int $idTentative,
        int $idQuestion,
        ?int $idOption,
        ?string $contenuReponse,
    ): ReponseEtudiant {
        return DB::transaction(function () use ($etudiant, $idTentative, $idQuestion, $idOption, $contenuReponse): ReponseEtudiant {
            $tentative = Tentative::where('idTentative', $idTentative)
                ->where('idUtilisateur', $etudiant->idUtilisateur)
                ->lockForUpdate()
                ->first();
            if (!$tentative) {
                throw new NotFoundHttpException('Tentative non trouvée ou non autorisée.');
            }
            if (!$tentative->isEnCours()) {
                throw new TentativeClosedException();
            }

            $defi = Defi::where('idDefi', $tentative->idDefi)->first();
            if (!$defi) {
                throw new UnprocessableEntityHttpException('Défi associé introuvable.');
            }

            $question = QuestionDefi::with('defi')->where('idQuestion', $idQuestion)
                ->where('idDefi', $tentative->idDefi)
                ->lockForUpdate()
                ->first();
            if (!$question) {
                throw new UnprocessableEntityHttpException('Cette question n’appartient pas au défi de cette tentative.');
            }
            if ($defi->typeDefi === Defi::TYPE_QCM && ($question->typeQuestionDefi !== QuestionDefi::TYPE_QCM || $idOption === null)) {
                throw new UnprocessableEntityHttpException('Une option valide est obligatoire pour une question QCM.');
            }

            $dernierEssai = (int) ReponseEtudiant::where('idTentative', $tentative->idTentative)
                ->where('idQuestion', $question->idQuestion)
                ->max('numeroEssai');
            $numeroEssai = $dernierEssai + 1;
            if ($numeroEssai > 255) {
                throw new UnprocessableEntityHttpException('Le nombre maximal d’essais enregistré pour cette question est atteint.');
            }

            $correction = $this->correctionService->corrigerReponseDetaillee(
                $question,
                $idOption,
                $contenuReponse,
                $numeroEssai
            );
            $reponse = ReponseEtudiant::create([
                'idTentative' => $tentative->idTentative,
                'idQuestion' => $question->idQuestion,
                'idOption' => $idOption,
                'contenuReponseEtudiant' => $correction['representation'],
                'estCorrecteReponseEtudiant' => $correction['estCorrecte'],
                'numeroEssai' => $numeroEssai,
                'pointsObtenus' => $correction['pointsObtenus'],
                'dateReponse' => now(),
            ]);

            $tentative->update(['nbEssais' => $tentative->reponses()->count()]);

            // Conserve la contribution individuelle au résultat collectif.
            app(EquipeService::class)->enregistrerContribution($etudiant, $tentative, $reponse);

            return $reponse->load('tentative');
        }, 3);
    }

    /** Finaliser une tentative une seule fois et enregistrer son résultat serveur. */
    public function soumettreTentative(Utilisateur $etudiant, int $idTentative): Tentative
    {
        $tentativeFinalisee = DB::transaction(function () use ($etudiant, $idTentative): Tentative {
            $tentative = Tentative::where('idTentative', $idTentative)
                ->where('idUtilisateur', $etudiant->idUtilisateur)
                ->lockForUpdate()
                ->first();
            if (!$tentative) {
                throw new NotFoundHttpException('Tentative non trouvée ou non autorisée.');
            }
            if (!$tentative->isEnCours()) {
                throw new TentativeClosedException();
            }

            $scoreData = $this->correctionService->calculerScoreTentative($tentative);
            $statutFinal = $scoreData['estReussie'] ? Tentative::STATUT_REUSSIE : Tentative::STATUT_ECHOUEE;

            $premiereReussite = $statutFinal === Tentative::STATUT_REUSSIE
                && ! Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
                    ->where('idDefi', $tentative->idDefi)
                    ->where('statutTentative', Tentative::STATUT_REUSSIE)
                    ->exists();

            // Meilleure note déjà obtenue : seule la progression est créditée (max 5 par jeu).
            $meilleuresEtoiles = Tentative::etoilesPourScore((float) Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idDefi', $tentative->idDefi)
                ->where('statutTentative', Tentative::STATUT_REUSSIE)
                ->max('scoreTentative'));

            $tentative->update([
                'pointsTotal' => $scoreData['pointsTotal'],
                'nbEssais' => $scoreData['nbEssais'],
                'scoreTentative' => $scoreData['scoreSur10'],
                'dateFinTentative' => now(),
                'statutTentative' => $statutFinal,
            ]);

            if ($statutFinal === Tentative::STATUT_ECHOUEE) {
                $this->starService->debiterEchecTentative($etudiant, (int) $tentative->idTentative);
                $this->notificationService->verifierBlocageEtNotifier($etudiant, (int) $tentative->idDefi);
                $defiRef = Defi::find($tentative->idDefi);
                if ($defiRef) {
                    app(RoomValidationService::class)->synchroniserEtatSalle($etudiant, (int) $defiRef->idSalle);
                }
            } else {
                $defiValide = Defi::where('idDefi', $tentative->idDefi)
                    ->where('statutValidation', Defi::STATUT_VALIDE)
                    ->exists();
                if ($defiValide) {
                    $this->xpService->attribuerXPParCode(
                        $etudiant,
                        'DEFI_REUSSI',
                        'defi:' . $tentative->idDefi . ':reussite',
                        'Réussite du défi ' . $tentative->idDefi,
                        idTentative: (int) $tentative->idTentative,
                    );

                    if ($premiereReussite) {
                        $this->xpService->attribuerXPParCode(
                            $etudiant,
                            'BONUS_PREMIERE_TENTATIVE',
                            'tentative:' . $tentative->idTentative . ':bonus-premiere-reussite',
                            'Première réussite du défi ' . $tentative->idDefi,
                            idTentative: (int) $tentative->idTentative,
                        );
                    }

                    $indiceConsulte = UtilisationIndice::where('idUtilisateur', $etudiant->idUtilisateur)
                        ->where('idTentative', $tentative->idTentative)
                        ->exists();
                    if (! $indiceConsulte) {
                        $this->xpService->attribuerXPParCode(
                            $etudiant,
                            'BONUS_SANS_INDICE',
                            'tentative:' . $tentative->idTentative . ':bonus-sans-indice',
                            'Réussite sans indice du défi ' . $tentative->idDefi,
                            idTentative: (int) $tentative->idTentative,
                        );
                    }
                } else {
                    Log::warning('XP de réussite ignoré : tentative réussie liée à un défi non validé.', [
                        'idUtilisateur' => $etudiant->idUtilisateur,
                        'idTentative' => $tentative->idTentative,
                        'idDefi' => $tentative->idDefi,
                    ]);
                }
                $gain = Tentative::etoilesPourScore($scoreData['scoreSur10']) - $meilleuresEtoiles;
                if ($gain > 0) {
                    $this->starService->crediterEtoiles($etudiant, $gain, 'Performance au défi ' . $tentative->idDefi, (int) $tentative->idTentative);
                }
                $this->progressionService->validerReussiteTentative($etudiant, $tentative);
            }

            return $tentative->fresh(['defi.questions', 'reponses']);
        }, 3);

        // Défi collaboratif : agrège les contributions de l'équipe puis resynchronise la salle.
        if ($tentativeFinalisee->idEquipe) {
            app(EquipeService::class)->recalculerResultat((int) $tentativeFinalisee->idEquipe);
            $idSalle = $tentativeFinalisee->defi?->idSalle;
            if ($idSalle) {
                app(RoomValidationService::class)->synchroniserEtatSalle($etudiant, (int) $idSalle);
            }
        }

        if ($tentativeFinalisee->isReussie()) {
            $this->badgeService->verifierEtAttribuerSansBloquer($etudiant);
        }

        return $tentativeFinalisee;
    }

    /** Historique personnel paginé. */
    public function getHistorique(Utilisateur $etudiant, array $filters = []): LengthAwarePaginator
    {
        $query = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
            ->with(['defi:idDefi,titreDefi,typeDefi,scoreMinimum,idSalle', 'defi.salle:idSalle,nomSalle']);

        if (!empty($filters['statutTentative'])) {
            $query->where('statutTentative', $filters['statutTentative']);
        }

        $perPage = isset($filters['per_page']) ? (int) $filters['per_page'] : 15;
        return $query->orderByDesc('idTentative')->paginate(min(max($perPage, 1), 100));
    }

    /** Détail strictement limité au propriétaire. */
    public function getTentativeDetails(Utilisateur $etudiant, int $idTentative): Tentative
    {
        $tentative = Tentative::where('idTentative', $idTentative)
            ->where('idUtilisateur', $etudiant->idUtilisateur)
            ->with([
                'defi:idDefi,titreDefi,consigne,typeDefi,scoreMinimum,idSalle',
                'defi.salle:idSalle,nomSalle',
                'reponses.question',
                'reponses.option',
            ])
            ->first();

        if (!$tentative) {
            throw new NotFoundHttpException('Tentative non trouvée ou non autorisée.');
        }

        return $tentative;
    }
}
