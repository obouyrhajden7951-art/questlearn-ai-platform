<?php

namespace App\Services;

use App\Models\Utilisateur;
use App\Models\Defi;
use App\Models\SalleJeu;
use App\Models\ProgressionEtudiant;
use App\Exceptions\DefiNotAccessibleException;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EtudiantDefiService
{
    public function __construct(
        protected EtudiantJeuService $etudiantJeuService,
        protected EtudiantGroupeAccesService $groupeAccesService,
    ) {}

    /**
     * Obtenir les IDs des salles autorisées pour l'étudiant via son groupe actif et son parcours.
     */
    public function getSallesAutoriseesIds(Utilisateur $etudiant): array
    {
        $groupe = $this->groupeAccesService->getGroupeActifCoherent($etudiant);
        if (! $groupe || ! $groupe->parcours) {
            return [];
        }

        $parcours = $groupe->parcours;

        $idSallesParcours = $parcours->salles->pluck('idSalle')->map(fn ($id) => (int) $id)->all();
        if ($idSallesParcours === []) {
            return [];
        }

        // Initialiser les lignes manquantes avant toute décision d'accès.
        $this->etudiantJeuService->getMonParcours($etudiant);

        return ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
            ->whereIn('idSalle', $idSallesParcours)
            ->whereIn('statutProgressionEtudiant', [
                ProgressionEtudiant::STATUT_DEBLOQUEE,
                ProgressionEtudiant::STATUT_EN_COURS,
                ProgressionEtudiant::STATUT_TERMINEE,
            ])
            ->pluck('idSalle')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Liste des défis validés des salles accessibles à l'étudiant.
     */
    public function getDefisAccessibles(Utilisateur $etudiant): Collection
    {
        $sallesIds = $this->getSallesAutoriseesIds($etudiant);
        if (empty($sallesIds)) {
            return new Collection();
        }

        return Defi::whereIn('idSalle', $sallesIds)
            ->where('statutValidation', Defi::STATUT_VALIDE)
            ->whereNull('dateRetrait')
            ->with(['salle.chapitre'])
            ->orderBy('idDefi', 'asc')
            ->get();
    }

    /**
     * Consulter les détails d'un défi pour l'étudiant (seulement si validé et dans son parcours).
     * Les solutions et estCorrecteOptionReponse sont STRICTEMENT masquées.
     */
    public function getDefiDetails(Utilisateur $etudiant, int $idDefi): Defi
    {
        $sallesIds = $this->getSallesAutoriseesIds($etudiant);

        $defi = Defi::with([
            'salle.chapitre.ressources',
            'questions' => function ($q) {
                $q->orderBy('ordreQuestionDefi', 'asc')->with([
                    'options' => function ($opt) {
                        // Masquer estCorrecteOptionReponse
                        $opt->select(['idOption', 'idQuestion', 'texteOptionReponse']);
                    }
                ]);
            },
        ])->find($idDefi);

        if (!$defi) {
            throw new NotFoundHttpException("Défi non trouvé.");
        }

        // Vérification de sécurité : le défi doit être dans une salle de son parcours
        if (!in_array($defi->idSalle, $sallesIds, true)) {
            throw new DefiNotAccessibleException("Ce défi ne fait pas partie du parcours de votre groupe actif.");
        }

        // Vérification : le défi doit être validé
        if (!$defi->isValide()) {
            throw new DefiNotAccessibleException("Ce défi n'a pas encore été validé par un administrateur.");
        }
        if ($defi->isRetire()) {
            throw new DefiNotAccessibleException('Ce défi a été retiré et n’est plus accessible pour un nouvel accès.');
        }

        return $defi;
    }
}
