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
    public function __construct(protected EtudiantGroupeAccesService $groupeAccesService) {}

    /**
     * Get accessible courses for the authenticated student.
     * Accessible only if:
     * - The student has an active group (appartenance_groupe -> groupe -> cours).
     * - The course is PUBLIE.
     */
    public function getCoursAccessibles(Utilisateur $etudiant): Collection
    {
        $activeGroup = $this->groupeAccesService->getGroupeActifCoherent($etudiant);

        if (! $activeGroup) {
            return collect();
        }

        // Les chapitres sont chargés : l'assistant IA (et le catalogue) en ont besoin
        // pour proposer un chapitre à sélectionner (CHATBOT_COURS exige un chapitre).
        return Cours::where('idCours', $activeGroup->idCours)
            ->where('statutCours', Cours::STATUT_PUBLIE)
            ->with(['chapitres' => fn ($q) => $q->orderBy('ordreChapitre', 'asc')->withCount('lecons')])
            ->withCount('chapitres')
            ->get();
    }

    /**
     * Verify that student has access to course and course is published.
     *
     * @throws CourseNotAccessibleException
     */
    public function verifyCourseAccess(int $idCours, Utilisateur $etudiant): Cours
    {
        $activeGroup = $this->groupeAccesService->getGroupeActifCoherent($etudiant);

        if (! $activeGroup || (int) $activeGroup->idCours !== $idCours) {
            throw new CourseNotAccessibleException();
        }

        $cours = Cours::where('idCours', $idCours)
            ->where('statutCours', Cours::STATUT_PUBLIE)
            ->first();

        if (! $cours) {
            throw new CourseNotAccessibleException();
        }

        return $cours;
    }

    /**
     * Detailed view of a course for an authorized student.
     */
    public function getCoursDetails(int $idCours, Utilisateur $etudiant): Cours
    {
        $this->verifyCourseAccess($idCours, $etudiant);

        return Cours::with([
            'chapitres' => fn ($q) => $q->orderBy('ordreChapitre', 'asc')->withCount('lecons'),
        ])->findOrFail($idCours);
    }

    /**
     * View chapter details for an authorized student.
     */
    public function getChapitreDetails(int $idChapitre, Utilisateur $etudiant): Chapitre
    {
        $chapitre = Chapitre::with(['cours', 'objectifsPedagogiques', 'lecons' => fn ($q) => $q->orderBy('ordreLecon', 'asc')->withCount('ressources')])
            ->findOrFail($idChapitre);

        $this->verifyCourseAccess($chapitre->idCours, $etudiant);

        return $chapitre;
    }

    /**
     * View lesson details for an authorized student.
     */
    public function getLeconDetails(int $idLecon, Utilisateur $etudiant): Lecon
    {
        $lecon = Lecon::with(['chapitre.cours', 'ressources'])->findOrFail($idLecon);

        $this->verifyCourseAccess($lecon->chapitre->idCours, $etudiant);

        return $lecon;
    }

    /**
     * Verify access and get resource for file download.
     */
    public function getRessourceAccessible(int $idRessource, Utilisateur $etudiant): Ressource
    {
        $ressource = Ressource::with('lecon.chapitre.cours')->findOrFail($idRessource);

        $this->verifyCourseAccess($ressource->lecon->chapitre->idCours, $etudiant);

        return $ressource;
    }
}
