<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Services\Statistics\StudentStatisticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentDashboardController extends Controller
{
    public function __construct(private StudentStatisticsService $statsService) {}

    /**
     * Tableau de bord complet de l'étudiant connecté.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $etudiant = $request->user();
        $data = $this->statsService->tableauDeBord($etudiant->idUtilisateur);

        return response()->json(['data' => $data]);
    }

    /**
     * Indicateurs statistiques principaux.
     */
    public function statistics(Request $request): JsonResponse
    {
        $etudiant = $request->user();
        $indicateurs = $this->statsService->indicateursPrincipaux($etudiant->idUtilisateur);

        return response()->json(['data' => $indicateurs]);
    }

    /**
     * Progression dans les salles du parcours.
     */
    public function progression(Request $request): JsonResponse
    {
        $etudiant = $request->user();
        $progression = $this->statsService->progressionSalles($etudiant->idUtilisateur);

        return response()->json(['data' => $progression]);
    }

    /**
     * Évolution chronologique des scores (pour graphique frontend).
     */
    public function scoreEvolution(Request $request): JsonResponse
    {
        $etudiant = $request->user();
        $limite = $request->integer('limite', 20);
        $evolution = $this->statsService->evolutionScores($etudiant->idUtilisateur, $limite);

        return response()->json(['data' => $evolution]);
    }
}
