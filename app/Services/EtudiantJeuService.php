<?php

namespace App\Services;

use App\Models\Utilisateur;
use App\Models\Parcours;
use App\Models\SalleJeu;
use App\Models\PersonnageIA;
use App\Models\ChoixPersonnage;
use App\Models\ProgressionEtudiant;
use App\Exceptions\CharacterAlreadyChosenException;
use App\Exceptions\ParcoursNotAccessibleException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EtudiantJeuService
{
    public function __construct(protected EtudiantGroupeAccesService $groupeAccesService) {}

    /**
     * Récupérer le parcours actif de l'étudiant via son groupe, avec initialisation automatique de la progression si nécessaire.
     */
    public function getMonParcours(Utilisateur $etudiant): array
    {
        // 1. Trouver le groupe actif de l'étudiant
        $groupe = $this->groupeAccesService->getGroupeActifCoherent($etudiant);
        $parcours = $groupe?->parcours;

        if (! $groupe || ! $parcours) {
            throw new ParcoursNotAccessibleException("Aucun parcours pédagogique actif n'est attribué à votre groupe.");
        }

        // 2. Initialiser la progression de l'étudiant si elle n'existe pas encore (logique sp_initialiser_progression_parcours)
        $this->initialiserProgressionSiNecessaire($etudiant, $parcours);

        // 3. Charger les étapes ordonnées avec les salles et le statut de progression de l'étudiant
        $etapes = $parcours->etapes()
            ->orderBy('ordreEtapeParcours', 'asc')
            ->with(['salle.chapitre'])
            ->get();

        $progressions = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
            ->whereIn('idSalle', $etapes->pluck('idSalle'))
            ->get()
            ->keyBy('idSalle');

        $sallesAvecProgression = $etapes->map(function ($etape) use ($progressions) {
            $salle = $etape->salle;
            $progression = $progressions->get($salle->idSalle);

            return [
                'idEtape' => $etape->idEtape,
                'ordreEtapeParcours' => $etape->ordreEtapeParcours,
                'salle' => [
                    'idSalle' => $salle->idSalle,
                    'nomSalle' => $salle->nomSalle,
                    'descriptionSalleJeu' => $salle->descriptionSalleJeu,
                    'ordreSalleJeu' => $salle->ordreSalleJeu,
                    'typeSalle' => $salle->typeSalle,
                    'deblocageSequentielDefis' => (bool) ($salle->deblocageSequentielDefis ?? false),
                    'cleRequiseCode' => $salle->cleRequiseCode,
                    'image3dUrl' => $salle->image3d_url,
                    'scene3dUrl' => $salle->scene3d_url,
                    'chapitre' => $salle->chapitre ? [
                        'idChapitre' => $salle->chapitre->idChapitre,
                        'titreChapitre' => $salle->chapitre->titreChapitre,
                    ] : null,
                ],
                'progression' => [
                    'idProgression' => $progression?->idProgression,
                    'statutProgression' => $progression?->statutProgressionEtudiant ?? ProgressionEtudiant::STATUT_VERROUILLEE,
                    'scoreSalle' => $progression?->scoreSalle,
                    'progressionPourcentage' => match ($progression?->statutProgressionEtudiant) {
                        ProgressionEtudiant::STATUT_TERMINEE => 100,
                        ProgressionEtudiant::STATUT_EN_COURS => 50,
                        default => 0,
                    },
                    'dateDeblocage' => $progression?->dateDeblocage,
                    'dateCompletion' => $progression?->dateCompletion,
                    'sourceDeblocage' => $progression?->sourceDeblocage ?? ProgressionEtudiant::SOURCE_AUTOMATIQUE,
                ],
            ];
        });

        // Prochaine destination : première étape non terminée dans l'ordre du parcours.
        $prochaine = $sallesAvecProgression->first(
            fn (array $etape): bool => $etape['progression']['statutProgression'] !== ProgressionEtudiant::STATUT_TERMINEE
        );

        return [
            'groupe' => [
                'idGroupe' => $groupe->idGroupe,
                'nomGroupe' => $groupe->nomGroupe,
            ],
            'parcours' => [
                'idParcours' => $parcours->idParcours,
                'nomParcours' => $parcours->nomParcours,
                'descriptionParcours' => $parcours->descriptionParcours,
                'statutParcours' => $parcours->statutParcours,
                'idCours' => $parcours->idCours,
                'titreCours' => $parcours->cours?->titreCours,
            ],
            'etapes' => $sallesAvecProgression,
            'prochaineDestination' => $prochaine ? [
                'idSalle' => $prochaine['salle']['idSalle'],
                'nomSalle' => $prochaine['salle']['nomSalle'],
                'statut' => $prochaine['progression']['statutProgression'],
            ] : null,
        ];
    }

    /**
     * Initialiser la progression de l'étudiant dans le parcours selon la procédure stockée :
     * Première étape : DEBLOQUEE
     * Autres étapes : VERROUILLEE
     */
    protected function initialiserProgressionSiNecessaire(Utilisateur $etudiant, Parcours $parcours): void
    {
        $etapes = $parcours->etapes()->orderBy('ordreEtapeParcours', 'asc')->get();
        if ($etapes->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($etudiant, $etapes) {
            foreach ($etapes as $index => $etape) {
                $statutInitial = ($index === 0)
                    ? ProgressionEtudiant::STATUT_DEBLOQUEE
                    : ProgressionEtudiant::STATUT_VERROUILLEE;

                $dateDeblocage = ($index === 0) ? now() : null;

                ProgressionEtudiant::firstOrCreate(
                    [
                        'idUtilisateur' => $etudiant->idUtilisateur,
                        'idSalle' => $etape->idSalle,
                    ],
                    [
                        'statutProgressionEtudiant' => $statutInitial,
                        'dateDeblocage' => $dateDeblocage,
                        'sourceDeblocage' => ProgressionEtudiant::SOURCE_AUTOMATIQUE,
                    ]
                );
            }
        });
    }

    /**
     * Liste des personnages IA disponibles pour les étudiants.
     */
    public function getPersonnagesDisponibles(): Collection
    {
        return PersonnageIA::orderBy('nomPersonnageIA', 'asc')->get();
    }

    /**
     * Choisir définitivement un personnage IA.
     * Enforce RG-59 / trg_before_update_choix_personnage : irréversible.
     */
    public function choisirPersonnage(Utilisateur $etudiant, int $idPersonnage): ChoixPersonnage
    {
        $personnage = PersonnageIA::find($idPersonnage);
        if (!$personnage) {
            throw new NotFoundHttpException("Le personnage IA sélectionné n'existe pas.");
        }

        // Vérifier si l'étudiant a déjà un choix enregistré (RG-59)
        $dejaChoisi = ChoixPersonnage::where('idUtilisateur', $etudiant->idUtilisateur)->exists()
            || !empty($etudiant->dateChoixPersonnage);

        if ($dejaChoisi) {
            throw new CharacterAlreadyChosenException("Vous avez déjà choisi votre personnage IA. Ce choix est définitif et irréversible (RG-59).");
        }

        return DB::transaction(function () use ($etudiant, $personnage) {
            // Mettre à jour l'utilisateur
            $etudiant->dateChoixPersonnage = now();
            $etudiant->save();

            // Créer le choix
            return ChoixPersonnage::create([
                'idUtilisateur' => $etudiant->idUtilisateur,
                'idPersonnage' => $personnage->idPersonnage,
                'dateChoix' => now(),
            ])->load('personnage');
        });
    }

    /**
     * Récupérer le personnage IA actuellement choisi par l'étudiant.
     */
    public function getMonPersonnage(Utilisateur $etudiant): ?PersonnageIA
    {
        $choix = ChoixPersonnage::where('idUtilisateur', $etudiant->idUtilisateur)
            ->with('personnage')
            ->first();

        return $choix?->personnage;
    }
}
