<?php

namespace App\Services;

use App\Exceptions\CourseNotAccessibleException;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Lecon;
use App\Models\Ressource;
use App\Models\Utilisateur;
use Illuminate\Support\Collection;

class EtudiantCoursService
{
    public function __construct(
        protected EtudiantGroupeAccesService $groupeAccesService,
        protected AccessCodeService $accessCodeService,
    ) {}

    /**
     * Liste des cours publiés accessibles à l'étudiant connecté
     * (appartenance à un groupe autorisé + code d'accès validé si exigé).
     */
    public function getCoursAccessibles(Utilisateur $etudiant): Collection
    {
        $groupes = $this->groupeAccesService->getGroupesActifsCoherents($etudiant);
        $groupIds = $groupes->pluck('idGroupe')->map(fn ($id) => (int) $id)->all();
        $allowedCourseIds = $this->groupeAccesService->getCoursAutorisesIds($etudiant);

        if ($allowedCourseIds === []) {
            return collect();
        }

        return Cours::whereIn('idCours', $allowedCourseIds)
            ->where('statutCours', Cours::STATUT_PUBLIE)
            ->withCount('chapitres')
            ->get()
            ->filter(function (Cours $cours) use ($etudiant, $groupIds): bool {
                if (! $this->accessCodeService->coursExigeCode($cours, $groupIds)) {
                    return true;
                }

                return $this->accessCodeService->etudiantAValideCode((int) $cours->idCours, (int) $etudiant->idUtilisateur);
            })
            ->values();
    }

    /**
     * Catalogue global : affiche tous les cours publiés à tout étudiant validé,
     * en distinguant explicitement cours accessibles et cours verrouillés.
     *
     * @return list<array<string, mixed>>
     */
    public function getCatalogueGlobal(Utilisateur $etudiant): array
    {
        if (! $etudiant->isEtudiant() || ! $etudiant->isActive()) {
            throw new CourseNotAccessibleException('Votre compte doit être validé pour consulter le catalogue.');
        }

        $groupes = $this->groupeAccesService->getGroupesActifsCoherents($etudiant);
        $groupIds = $groupes->pluck('idGroupe')->map(fn ($id) => (int) $id)->all();
        $allowedCourseIds = $this->groupeAccesService->getCoursAutorisesIds($etudiant);

        $courses = Cours::where('statutCours', Cours::STATUT_PUBLIE)
            ->withCount('chapitres')
            ->with([
                'chapitres' => fn ($q) => $q->orderBy('ordreChapitre')->with('objectifsPedagogiques'),
            ])
            ->orderByDesc('idCours')
            ->get();

        return $courses->map(function (Cours $cours) use ($etudiant, $groupIds, $allowedCourseIds): array {
            return $this->buildCatalogEntry($cours, $etudiant, $groupIds, $allowedCourseIds);
        })->values()->all();
    }

    /**
     * Fiche de présentation d'un cours publié depuis le catalogue global
     * (accessible à tout étudiant validé même si le contenu complet est verrouillé).
     *
     * @return array<string, mixed>
     */
    public function getCoursPresentation(int $idCours, Utilisateur $etudiant): array
    {
        if (! $etudiant->isEtudiant() || ! $etudiant->isActive()) {
            throw new CourseNotAccessibleException('Votre compte doit être validé pour consulter cette fiche de cours.');
        }

        $cours = Cours::where('idCours', $idCours)
            ->where('statutCours', Cours::STATUT_PUBLIE)
            ->withCount('chapitres')
            ->with([
                'chapitres' => fn ($q) => $q->orderBy('ordreChapitre')->with(['objectifsPedagogiques', 'ressources']),
            ])
            ->firstOrFail();

        $groupes = $this->groupeAccesService->getGroupesActifsCoherents($etudiant);
        $groupIds = $groupes->pluck('idGroupe')->map(fn ($id) => (int) $id)->all();
        $allowedCourseIds = $this->groupeAccesService->getCoursAutorisesIds($etudiant);

        return $this->buildCatalogEntry($cours, $etudiant, $groupIds, $allowedCourseIds, includePresentationChapters: true);
    }

    /**
     * Vérifie les 5 conditions obligatoires d'accès au cours :
     * 1. Compte validé, 2. Non suspendu, 3. Groupe autorisé, 4. Code valide si exigé, 5. Cours publié.
     *
     * @throws CourseNotAccessibleException
     */
    public function verifyCourseAccess(int $idCours, Utilisateur $etudiant): Cours
    {
        if (! $etudiant->isEtudiant() || ! $etudiant->isActive()) {
            throw new CourseNotAccessibleException('Votre compte n’est pas validé ou est suspendu.');
        }

        $groupes = $this->groupeAccesService->getGroupesActifsCoherents($etudiant);
        $groupIds = $groupes->pluck('idGroupe')->map(fn ($id) => (int) $id)->all();
        $allowedCourseIds = $this->groupeAccesService->getCoursAutorisesIds($etudiant);

        if (! in_array($idCours, $allowedCourseIds, true)) {
            throw new CourseNotAccessibleException("Ce cours n'est pas autorisé pour votre groupe.");
        }

        $cours = Cours::where('idCours', $idCours)
            ->where('statutCours', Cours::STATUT_PUBLIE)
            ->first();

        if (! $cours) {
            throw new CourseNotAccessibleException("Ce cours n'est pas publié.");
        }

        if ($this->accessCodeService->coursExigeCode($cours, $groupIds)
            && ! $this->accessCodeService->etudiantAValideCode($idCours, (int) $etudiant->idUtilisateur)) {
            throw new CourseNotAccessibleException("Un code d'accès valide est requis pour ouvrir ce cours.");
        }

        return $cours;
    }

    public function getCoursDetails(int $idCours, Utilisateur $etudiant): Cours
    {
        $this->verifyCourseAccess($idCours, $etudiant);

        return Cours::with([
            'chapitres' => fn ($q) => $q->orderBy('ordreChapitre', 'asc')
                ->where(function ($sub): void {
                    $sub->whereNull('statutPublication')->orWhere('statutPublication', 'PUBLIE');
                })
                ->withCount('lecons'),
        ])->findOrFail($idCours);
    }

    public function getChapitreDetails(int $idChapitre, Utilisateur $etudiant): Chapitre
    {
        $chapitre = Chapitre::with([
            'cours',
            'objectifsPedagogiques',
            'ressources',
            'ressourcesDirectes',
            'lecons' => fn ($q) => $q->orderBy('ordreLecon', 'asc')
                ->where(function ($sub): void {
                    $sub->whereNull('statutPublication')->orWhere('statutPublication', 'PUBLIE');
                })
                ->withCount('ressources'),
        ])->findOrFail($idChapitre);

        if ($chapitre->statutPublication === Chapitre::STATUT_BROUILLON) {
            throw new CourseNotAccessibleException('Ce chapitre n’est pas encore publié.');
        }

        $this->verifyCourseAccess($chapitre->idCours, $etudiant);
        app(ParcoursPedagogiqueService::class)->assertChapitreDebloque($etudiant, $chapitre);

        return $chapitre;
    }

    public function getLeconDetails(int $idLecon, Utilisateur $etudiant): Lecon
    {
        $lecon = Lecon::with(['chapitre.cours', 'ressources'])->findOrFail($idLecon);

        if ($lecon->chapitre?->statutPublication === Chapitre::STATUT_BROUILLON
            || $lecon->statutPublication === Lecon::STATUT_BROUILLON) {
            throw new CourseNotAccessibleException('Cette leçon n’est pas encore publiée.');
        }

        $this->verifyCourseAccess($lecon->chapitre->idCours, $etudiant);
        app(ParcoursPedagogiqueService::class)->assertChapitreDebloque($etudiant, $lecon->chapitre);

        return $lecon;
    }

    public function getRessourceAccessible(int $idRessource, Utilisateur $etudiant): Ressource
    {
        $ressource = Ressource::with(['lecon.chapitre.cours', 'chapitre.cours'])->findOrFail($idRessource);
        $chapitre = $ressource->lecon?->chapitre ?? $ressource->chapitre;
        $courseId = $chapitre?->idCours ?? $ressource->chapitre?->idCours;

        if (! $courseId) {
            throw new CourseNotAccessibleException();
        }

        $this->verifyCourseAccess((int) $courseId, $etudiant);

        // Une ressource d'un chapitre verrouillé ne doit jamais être consultable par URL directe.
        if ($chapitre) {
            app(ParcoursPedagogiqueService::class)->assertChapitreDebloque($etudiant, $chapitre);
        }

        return $ressource;
    }

    /**
     * @param  list<int>  $groupIds
     * @param  list<int>  $allowedCourseIds
     * @return array<string, mixed>
     */
    private function buildCatalogEntry(
        Cours $cours,
        Utilisateur $etudiant,
        array $groupIds,
        array $allowedCourseIds,
        bool $includePresentationChapters = false
    ): array {
        $estDansGroupe = in_array((int) $cours->idCours, $allowedCourseIds, true);
        $codeRequis = $this->accessCodeService->coursExigeCode($cours, $groupIds);
        $codeValide = $codeRequis
            ? $this->accessCodeService->etudiantAValideCode((int) $cours->idCours, (int) $etudiant->idUtilisateur)
            : true;

        $estAccessible = $estDansGroupe && (! $codeRequis || $codeValide);
        $motifVerrouillage = null;
        if (! $estDansGroupe) {
            $motifVerrouillage = "Ce cours n'est pas associé à votre groupe actif.";
        } elseif ($codeRequis && ! $codeValide) {
            $motifVerrouillage = "Un code d'accès est exigé pour ouvrir les chapitres de ce cours.";
        }

        $objectifs = is_array($cours->objectifsResume) && $cours->objectifsResume !== []
            ? $cours->objectifsResume
            : $cours->chapitres
                ->flatMap(fn (Chapitre $ch) => $ch->objectifsPedagogiques->pluck('libelle'))
                ->filter()
                ->unique()
                ->values()
                ->all();

        $entry = [
            'idCours' => $cours->idCours,
            'titreCours' => $cours->titreCours,
            'descriptionCours' => $cours->descriptionCours,
            'categorie' => $cours->categorie ?? 'Informatique',
            'niveauDifficulte' => $cours->niveauDifficulte ?? 'INTERMEDIAIRE',
            'dureeEstimeeHeures' => $cours->dureeEstimeeHeures ?? max(2, $cours->chapitres_count * 2),
            'nombreChapitres' => $cours->chapitres_count ?? $cours->chapitres->count(),
            'objectifsPedagogiques' => $objectifs,
            'estDansGroupe' => $estDansGroupe,
            'codeRequis' => $codeRequis,
            'codeValide' => $codeValide,
            'estAccessible' => $estAccessible,
            'verrouille' => ! $estAccessible,
            'motifVerrouillage' => $motifVerrouillage,
        ];

        if ($includePresentationChapters) {
            $entry['chapitresApercu'] = $cours->chapitres->map(fn (Chapitre $ch) => [
                'idChapitre' => $ch->idChapitre,
                'titreChapitre' => $ch->titreChapitre,
                'descriptionChapitre' => $ch->descriptionChapitre,
                'ordreChapitre' => $ch->ordreChapitre,
                'objectifsPedagogiques' => $ch->objectifsPedagogiques->pluck('libelle')->values()->all(),
            ])->values()->all();

            $entry['ressourcesPresentation'] = $cours->chapitres
                ->flatMap(fn (Chapitre $ch) => $ch->ressources)
                ->filter(fn (Ressource $r) => (bool) ($r->estPresentation ?? false))
                ->map(fn (Ressource $r) => [
                    'idRessource' => $r->idRessource,
                    'titreRessource' => $r->titreRessource,
                    'typeRessource' => $r->typeRessource,
                    'descriptionRessource' => $r->descriptionRessource,
                ])
                ->values()
                ->all();
        }

        return $entry;
    }
}
