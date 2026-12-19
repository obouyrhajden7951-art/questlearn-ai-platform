<?php

namespace App\Services;

use App\Exceptions\ActiveMembershipConflictException;
use App\Exceptions\InactiveGroupException;
use App\Exceptions\InvalidParcoursForCoursException;
use App\Exceptions\InvalidStudentRoleException;
use App\Models\AppartenanceGroupe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\ProgressionEtudiant;
use App\Models\Tentative;
use App\Models\TransactionEtoile;
use App\Models\TransactionXP;
use App\Models\Utilisateur;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class GroupeService
{
    public function createGroupe(array $data): Groupe
    {
        $parcours = Parcours::findOrFail($data['idParcours']);

        if ((int) $parcours->idCours !== (int) $data['idCours']) {
            throw new InvalidParcoursForCoursException();
        }

        return DB::transaction(function () use ($data): Groupe {
            $groupe = Groupe::create([
                'idCours' => $data['idCours'],
                'idParcours' => $data['idParcours'],
                'nomGroupe' => $data['nomGroupe'],
                'descriptionGroupe' => $data['descriptionGroupe'] ?? null,
                'statutGroupe' => $data['statutGroupe'] ?? Groupe::STATUT_ACTIF,
            ]);

            $courseIds = array_values(array_unique(array_merge(
                [(int) $data['idCours']],
                array_map('intval', (array) ($data['idCoursMultiples'] ?? []))
            )));
            $this->syncPivotCourses($groupe, $courseIds);

            return $groupe->fresh(['cours', 'parcours', 'coursAssocies']);
        });
    }

    public function getGroupes(): Collection
    {
        return Groupe::with(['cours', 'parcours', 'coursAssocies'])
            ->withCount('etudiantsActifs')
            ->orderBy('idGroupe', 'desc')
            ->get();
    }

    public function getGroupeDetails(int $idGroupe): Groupe
    {
        return Groupe::with([
            'cours',
            'coursAssocies',
            'parcours',
            'etudiantsActifs',
            'appartenances.utilisateur',
        ])
            ->withCount('etudiantsActifs')
            ->findOrFail($idGroupe);
    }

    public function updateGroupe(int $idGroupe, array $data): Groupe
    {
        return DB::transaction(function () use ($idGroupe, $data): Groupe {
            $groupe = Groupe::findOrFail($idGroupe);

            $idCours = $data['idCours'] ?? $groupe->idCours;
            $idParcours = $data['idParcours'] ?? $groupe->idParcours;

            if (isset($data['idCours']) || isset($data['idParcours'])) {
                $parcours = Parcours::findOrFail($idParcours);
                if ((int) $parcours->idCours !== (int) $idCours) {
                    throw new InvalidParcoursForCoursException();
                }
            }

            $statut = $data['statutGroupe'] ?? $groupe->statutGroupe;
            $dateArchivage = $statut === Groupe::STATUT_ARCHIVE
                ? ($groupe->dateArchivage ?? Carbon::now())
                : null;

            $groupe->update([
                'idCours' => $idCours,
                'idParcours' => $idParcours,
                'nomGroupe' => $data['nomGroupe'] ?? $groupe->nomGroupe,
                'descriptionGroupe' => array_key_exists('descriptionGroupe', $data) ? $data['descriptionGroupe'] : $groupe->descriptionGroupe,
                'statutGroupe' => $statut,
                'dateArchivage' => $dateArchivage,
            ]);

            if (array_key_exists('idCoursMultiples', $data) || isset($data['idCours'])) {
                $existingExtras = array_key_exists('idCoursMultiples', $data)
                    ? array_map('intval', (array) $data['idCoursMultiples'])
                    : $groupe->coursAssocies()->pluck('cours.idCours')->map(fn ($id) => (int) $id)->all();

                $courseIds = array_values(array_unique(array_merge([(int) $idCours], $existingExtras)));
                $this->syncPivotCourses($groupe, $courseIds);
            }

            return $groupe->fresh(['cours', 'parcours', 'coursAssocies'])->loadCount('etudiantsActifs');
        });
    }

    public function archiverGroupe(int $idGroupe): Groupe
    {
        $groupe = Groupe::findOrFail($idGroupe);
        $groupe->update([
            'statutGroupe' => Groupe::STATUT_ARCHIVE,
            'dateArchivage' => $groupe->dateArchivage ?? Carbon::now(),
        ]);

        return $groupe->fresh(['cours', 'parcours', 'coursAssocies'])->loadCount('etudiantsActifs');
    }

    /**
     * Associer un ou plusieurs cours au groupe (sans doublons).
     *
     * @param  list<int>  $coursIds
     */
    public function associerCours(int $idGroupe, array $coursIds): Groupe
    {
        return DB::transaction(function () use ($idGroupe, $coursIds): Groupe {
            $groupe = Groupe::findOrFail($idGroupe);
            $validIds = Cours::whereIn('idCours', array_map('intval', $coursIds))->pluck('idCours')->map(fn ($id) => (int) $id)->all();

            foreach ($validIds as $cid) {
                $exists = DB::table('groupe_cours')
                    ->where('idGroupe', $groupe->idGroupe)
                    ->where('idCours', $cid)
                    ->exists();
                if (! $exists) {
                    DB::table('groupe_cours')->insert([
                        'idGroupe' => $groupe->idGroupe,
                        'idCours' => $cid,
                        'idParcours' => $cid === (int) $groupe->idCours ? $groupe->idParcours : null,
                        'estPrincipal' => $cid === (int) $groupe->idCours,
                        'dateAssociation' => Carbon::now(),
                    ]);
                }
            }

            return $groupe->fresh(['cours', 'parcours', 'coursAssocies']);
        });
    }

    public function retirerCours(int $idGroupe, int $idCours): Groupe
    {
        $groupe = Groupe::findOrFail($idGroupe);
        if ((int) $groupe->idCours === $idCours) {
            throw new UnprocessableEntityHttpException('Impossible de retirer le cours principal du groupe sans changer de cours principal.');
        }

        DB::table('groupe_cours')
            ->where('idGroupe', $groupe->idGroupe)
            ->where('idCours', $idCours)
            ->delete();

        return $groupe->fresh(['cours', 'parcours', 'coursAssocies']);
    }

    /**
     * Assign a student to a group in a transaction.
     * Prevents duplicate active memberships on the same group, and enforces
     * single-active-group unless $allowMultiGroup is true.
     */
    public function affecterEtudiant(int $idGroupe, int $idUtilisateur, bool $allowMultiGroup = false): AppartenanceGroupe
    {
        return DB::transaction(function () use ($idGroupe, $idUtilisateur, $allowMultiGroup): AppartenanceGroupe {
            $utilisateur = Utilisateur::whereKey($idUtilisateur)->lockForUpdate()->firstOrFail();

            if (! $utilisateur->isEtudiant()) {
                throw new InvalidStudentRoleException();
            }

            $groupe = Groupe::findOrFail($idGroupe);

            if (! $groupe->isActif()) {
                throw new InactiveGroupException();
            }

            $sameGroupActive = AppartenanceGroupe::where('idUtilisateur', $idUtilisateur)
                ->where('idGroupe', $idGroupe)
                ->where('statutAppartenanceGroupe', AppartenanceGroupe::STATUT_ACTIF)
                ->first();

            if ($sameGroupActive) {
                throw new ActiveMembershipConflictException(
                    "L'étudiant est déjà affecté au groupe #{$idGroupe}."
                );
            }

            if (! $allowMultiGroup) {
                $activeMembership = AppartenanceGroupe::where('idUtilisateur', $idUtilisateur)
                    ->where('statutAppartenanceGroupe', AppartenanceGroupe::STATUT_ACTIF)
                    ->first();

                if ($activeMembership) {
                    throw new ActiveMembershipConflictException(
                        "L'étudiant possède déjà une appartenance active au groupe #{$activeMembership->idGroupe}."
                    );
                }
            }

            return AppartenanceGroupe::create([
                'idUtilisateur' => $idUtilisateur,
                'idGroupe' => $idGroupe,
                'dateDebutAppartenanceGroupe' => Carbon::now(),
                'dateFinAppartenanceGroupe' => null,
                'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
            ]);
        });
    }

    public function retirerEtudiant(int $idGroupe, int $idUtilisateur): AppartenanceGroupe
    {
        return DB::transaction(function () use ($idGroupe, $idUtilisateur): AppartenanceGroupe {
            $utilisateur = Utilisateur::whereKey($idUtilisateur)->lockForUpdate()->firstOrFail();

            if (! $utilisateur->isEtudiant()) {
                throw new InvalidStudentRoleException();
            }

            $membership = AppartenanceGroupe::where('idGroupe', $idGroupe)
                ->where('idUtilisateur', $idUtilisateur)
                ->where('statutAppartenanceGroupe', AppartenanceGroupe::STATUT_ACTIF)
                ->lockForUpdate()
                ->firstOrFail();

            $dateDebut = Carbon::parse($membership->dateDebutAppartenanceGroupe);
            $dateFin = Carbon::now()->startOfSecond();

            if ($dateFin <= $dateDebut) {
                $dateFin = $dateDebut->copy()->startOfSecond()->addSecond();
            }

            $membership->update([
                'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_TERMINE,
                'dateFinAppartenanceGroupe' => $dateFin,
            ]);

            return $membership->fresh();
        });
    }

    public function changerGroupe(int $idUtilisateur, int $nouveauIdGroupe): AppartenanceGroupe
    {
        return DB::transaction(function () use ($idUtilisateur, $nouveauIdGroupe): AppartenanceGroupe {
            $utilisateur = Utilisateur::whereKey($idUtilisateur)->lockForUpdate()->firstOrFail();

            if (! $utilisateur->isEtudiant()) {
                throw new InvalidStudentRoleException();
            }

            $nouveauGroupe = Groupe::findOrFail($nouveauIdGroupe);

            if (! $nouveauGroupe->isActif()) {
                throw new InactiveGroupException();
            }

            $currentMembership = AppartenanceGroupe::where('idUtilisateur', $idUtilisateur)
                ->where('statutAppartenanceGroupe', AppartenanceGroupe::STATUT_ACTIF)
                ->first();

            if ($currentMembership) {
                if ((int) $currentMembership->idGroupe === (int) $nouveauIdGroupe) {
                    return $currentMembership;
                }

                $dateDebut = Carbon::parse($currentMembership->dateDebutAppartenanceGroupe);
                $dateFin = Carbon::now()->startOfSecond();

                if ($dateFin <= $dateDebut) {
                    $dateFin = $dateDebut->copy()->startOfSecond()->addSecond();
                }

                $currentMembership->update([
                    'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_TERMINE,
                    'dateFinAppartenanceGroupe' => $dateFin,
                ]);
            }

            return AppartenanceGroupe::create([
                'idUtilisateur' => $idUtilisateur,
                'idGroupe' => $nouveauIdGroupe,
                'dateDebutAppartenanceGroupe' => Carbon::now(),
                'dateFinAppartenanceGroupe' => null,
                'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
            ]);
        });
    }

    /**
     * Progressions individuelles des étudiants d'un groupe.
     *
     * @return list<array<string, mixed>>
     */
    public function getProgressionsEtudiants(int $idGroupe): array
    {
        $groupe = Groupe::with(['etudiantsActifs', 'parcours.etapes'])->findOrFail($idGroupe);
        $salleIds = $groupe->parcours?->etapes->pluck('idSalle')->map(fn ($id) => (int) $id)->all() ?? [];
        $totalSalles = count($salleIds);

        $rows = [];
        foreach ($groupe->etudiantsActifs as $student) {
            $sallesTerminees = $totalSalles > 0
                ? ProgressionEtudiant::where('idUtilisateur', $student->idUtilisateur)
                    ->whereIn('idSalle', $salleIds)
                    ->where('statutProgressionEtudiant', ProgressionEtudiant::STATUT_TERMINEE)
                    ->count()
                : 0;

            $tentatives = Tentative::where('idUtilisateur', $student->idUtilisateur)
                ->whereIn('statutTentative', [Tentative::STATUT_REUSSIE, Tentative::STATUT_ECHOUEE]);

            $nbTentatives = (clone $tentatives)->count();
            $nbReussies = (clone $tentatives)->where('statutTentative', Tentative::STATUT_REUSSIE)->count();
            $scoreMoyen = $nbTentatives > 0 ? round((float) (clone $tentatives)->avg('scoreTentative'), 2) : 0.0;

            $soldeEtoiles = (int) TransactionEtoile::where('idUtilisateur', $student->idUtilisateur)
                ->selectRaw("COALESCE(SUM(CASE WHEN typeTransaction = 'GAIN' THEN nombre ELSE -nombre END), 0) as solde")
                ->value('solde');

            $xpTotal = (int) TransactionXP::where('idUtilisateur', $student->idUtilisateur)->sum('pointsXP');

            $rows[] = [
                'idUtilisateur' => $student->idUtilisateur,
                'nomComplet' => trim($student->prenomUtilisateur.' '.$student->nomUtilisateur),
                'email' => $student->email,
                'dateDebut' => $student->pivot?->dateDebutAppartenanceGroupe,
                'sallesTerminees' => $sallesTerminees,
                'totalSalles' => $totalSalles,
                'pourcentageProgression' => $totalSalles > 0 ? (int) round(($sallesTerminees / $totalSalles) * 100) : 0,
                'tentativesTotal' => $nbTentatives,
                'tentativesReussies' => $nbReussies,
                'scoreMoyen' => $scoreMoyen,
                'soldeEtoiles' => max(0, $soldeEtoiles),
                'xpTotal' => $xpTotal,
            ];
        }

        return $rows;
    }

    /**
     * Statistiques agrégées d'un groupe.
     *
     * @return array<string, mixed>
     */
    public function getStatistiquesGroupe(int $idGroupe): array
    {
        $groupe = Groupe::with('coursAssocies')->findOrFail($idGroupe);
        $progressions = $this->getProgressionsEtudiants($idGroupe);
        $count = count($progressions);

        $avgProgression = $count > 0
            ? round(array_sum(array_column($progressions, 'pourcentageProgression')) / $count, 1)
            : 0.0;
        $avgScore = $count > 0
            ? round(array_sum(array_column($progressions, 'scoreMoyen')) / $count, 2)
            : 0.0;
        $totalTentatives = array_sum(array_column($progressions, 'tentativesTotal'));
        $totalReussies = array_sum(array_column($progressions, 'tentativesReussies'));

        return [
            'idGroupe' => $groupe->idGroupe,
            'nomGroupe' => $groupe->nomGroupe,
            'statutGroupe' => $groupe->statutGroupe,
            'nombreEtudiantsActifs' => $count,
            'nombreCoursAssocies' => $groupe->coursAssocies->count(),
            'progressionMoyennePourcent' => $avgProgression,
            'scoreMoyen' => $avgScore,
            'tauxReussitePourcent' => $totalTentatives > 0 ? round(($totalReussies / $totalTentatives) * 100, 1) : 0.0,
            'progressionsIndividuelles' => $progressions,
        ];
    }

    /** @param list<int> $courseIds */
    private function syncPivotCourses(Groupe $groupe, array $courseIds): void
    {
        $now = Carbon::now();
        $existing = DB::table('groupe_cours')
            ->where('idGroupe', $groupe->idGroupe)
            ->pluck('idCours')
            ->map(fn ($id) => (int) $id)
            ->all();

        // Supprimer uniquement les cours retirés de la liste
        $toDelete = array_diff($existing, $courseIds);
        if ($toDelete !== []) {
            DB::table('groupe_cours')
                ->where('idGroupe', $groupe->idGroupe)
                ->whereIn('idCours', $toDelete)
                ->delete();
        }

        foreach ($courseIds as $cid) {
            $isMain = $cid === (int) $groupe->idCours;
            if (in_array($cid, $existing, true)) {
                DB::table('groupe_cours')
                    ->where('idGroupe', $groupe->idGroupe)
                    ->where('idCours', $cid)
                    ->update([
                        'estPrincipal' => $isMain,
                        'idParcours' => $isMain ? $groupe->idParcours : null,
                    ]);
            } else {
                DB::table('groupe_cours')->insert([
                    'idGroupe' => $groupe->idGroupe,
                    'idCours' => $cid,
                    'idParcours' => $isMain ? $groupe->idParcours : null,
                    'estPrincipal' => $isMain,
                    'dateAssociation' => $now,
                ]);
            }
        }
    }
}
