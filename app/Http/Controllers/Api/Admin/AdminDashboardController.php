<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Groupe;
use App\Models\Utilisateur;
use App\Services\Statistics\AdminStatisticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AdminDashboardController extends Controller
{
    public function __construct(private AdminStatisticsService $statsService) {}

    /**
     * Tableau de bord résumé de l'administrateur.
     * Résultat mis en cache 5 minutes (invalidé sur modifications majeures).
     */
    public function dashboard(Request $request): JsonResponse
    {
        $stats = Cache::remember('admin.dashboard.global', 300, fn () =>
            $this->statsService->statistiquesGlobales()
        );

        return response()->json(['data' => $stats]);
    }

    /**
     * Statistiques globales détaillées.
     */
    public function global(Request $request): JsonResponse
    {
        $stats = Cache::remember('admin.stats.global', 300, fn () =>
            $this->statsService->statistiquesGlobales()
        );

        return response()->json(['data' => $stats]);
    }

    /**
     * Liste des groupes avec leurs statistiques de base.
     */
    public function groups(Request $request): JsonResponse
    {
        $groupes = Groupe::select('idGroupe', 'nomGroupe', 'statutGroupe')
            ->withCount([
                'appartenancesActives as nb_etudiants_actifs',
            ])
            ->orderBy('idGroupe', 'asc')
            ->paginate($request->integer('per_page', 20));

        return response()->json(['data' => $groupes]);
    }

    /**
     * Statistiques détaillées d'un groupe spécifique.
     */
    public function groupStats(Request $request, int $groupId): JsonResponse
    {
        $groupe = Groupe::find($groupId);
        if (!$groupe) {
            return response()->json(['message' => 'Groupe introuvable.'], 404);
        }

        $cacheKey = "admin.stats.groupe.{$groupId}";
        $stats = Cache::remember($cacheKey, 180, fn () =>
            $this->statsService->statistiquesGroupe($groupId)
        );

        return response()->json([
            'groupe' => [
                'idGroupe' => $groupe->idGroupe,
                'nomGroupe' => $groupe->nomGroupe,
                'statutGroupe' => $groupe->statutGroupe,
            ],
            'statistiques' => $stats,
        ]);
    }

    /**
     * Liste des étudiants avec statistiques de base (paginated).
     */
    public function students(Request $request): JsonResponse
    {
        $query = Utilisateur::where('role', 'ETUDIANT')
            ->where('statutUtilisateur', 1)
            ->select('idUtilisateur', 'nomUtilisateur', 'prenomUtilisateur', 'email');

        if ($request->filled('idGroupe')) {
            $query->whereHas('appartenanceActive', fn ($q) =>
                $q->where('idGroupe', $request->integer('idGroupe'))
            );
        }

        $etudiants = $query->paginate($request->integer('per_page', 20));

        return response()->json(['data' => $etudiants]);
    }

    /**
     * Statistiques complètes d'un étudiant spécifique.
     */
    public function studentStats(Request $request, int $studentId): JsonResponse
    {
        $etudiant = Utilisateur::where('role', 'ETUDIANT')->find($studentId);
        if (!$etudiant) {
            return response()->json(['message' => 'Étudiant introuvable.'], 404);
        }

        $stats = $this->statsService->statistiquesEtudiant($studentId);

        return response()->json([
            'etudiant' => [
                'idUtilisateur' => $etudiant->idUtilisateur,
                'nom' => $etudiant->nomUtilisateur,
                'prenom' => $etudiant->prenomUtilisateur,
                'email' => $etudiant->email,
            ],
            'statistiques' => $stats,
        ]);
    }

    /**
     * Analyse des défis (top réussis / échoués / plus difficiles / plus tentés / plus d'indices).
     */
    public function challenges(Request $request): JsonResponse
    {
        $limite = $request->integer('limite', 10);
        $analyse = Cache::remember("admin.stats.challenges.{$limite}", 300, fn () =>
            $this->statsService->analyseDefis($limite)
        );

        return response()->json(['data' => $analyse]);
    }

    /** Résultats agrégés par chapitre. */
    public function chapters(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->statsService->statistiquesChapitres()]);
    }

    /** Résultats agrégés par salle de jeu. */
    public function rooms(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->statsService->statistiquesSalles()]);
    }

    /** Étudiants bloqués (3 échecs ou plus sur un défi sans réussite). */
    public function blockedStudents(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->statsService->etudiantsBloques(min(max($request->integer('limite', 20), 1), 100)),
        ]);
    }

    /** Export CSV des résultats pédagogiques. */
    public function export(Request $request): \Illuminate\Http\Response
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:etudiants,groupes,defis,salles,tentatives'],
        ]);

        $export = $this->statsService->exporterCsv($validated['type']);

        return response($export['content'], 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$export['filename'].'"',
        ]);
    }
}
