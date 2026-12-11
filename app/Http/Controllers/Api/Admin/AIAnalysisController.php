<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\AIProviderException;
use App\Http\Controllers\Controller;
use App\Models\AppartenanceGroupe;
use App\Models\DifficulteEtudiant;
use App\Models\Groupe;
use App\Models\ProgressionEtudiant;
use App\Models\Tentative;
use App\Models\Utilisateur;
use App\Services\AI\Analysis\AIAnalysisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AIAnalysisController extends Controller
{
    public function __construct(
        protected AIAnalysisService $analysisService
    ) {}

    /**
     * Obtenir les statistiques globales de suivi et d'analyse IA.
     */
    public function stats(): JsonResponse
    {
        $stats = $this->analysisService->getRepository()->getStats();

        // Compter les étudiants en alerte dans la base (ex: 3 échecs ou difficultés élevées)
        $studentsAtRiskCount = DifficulteEtudiant::where('niveauDifficulte', 'ELEVE')
            ->distinct('idUtilisateur')
            ->count('idUtilisateur');

        $stats['students_at_risk_in_db'] = $studentsAtRiskCount;
        $stats['provider_configured'] = $this->analysisService->getProvider()->isConfigured();
        $stats['provider_name'] = $this->analysisService->getProvider()->getProviderName();
        $stats['model_name'] = $this->analysisService->getProvider()->getModelName();

        return response()->json([
            'success' => true,
            'message' => 'Statistiques IA récupérées avec succès.',
            'data' => $stats,
        ]);
    }

    /**
     * Liste des étudiants avec leurs indicateurs pédagogiques et statut d'analyse.
     */
    public function students(Request $request): JsonResponse
    {
        $query = Utilisateur::where('role', Utilisateur::ROLE_ETUDIANT)
            ->where('statutUtilisateur', 1)
            ->with(['groupes']);

        // Recherche par nom, prénom ou email
        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('nomUtilisateur', 'like', "%{$search}%")
                  ->orWhere('prenomUtilisateur', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filtre par groupe
        if ($groupeId = $request->query('groupe_id')) {
            $query->whereHas('groupes', function ($q) use ($groupeId) {
                $q->where('groupe.idGroupe', $groupeId);
            });
        }

        $etudiants = $query->orderBy('nomUtilisateur')->get();
        $repository = $this->analysisService->getRepository();

        $result = $etudiants->map(function ($etudiant) use ($repository) {
            $latestAnalysis = $repository->getLatestForStudent($etudiant->idUtilisateur);

            // Progression
            $progTotal = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)->count();
            $progValidee = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('statutEtape', 'VALIDEE')->count();
            $progPct = $progTotal > 0 ? round(($progValidee / $progTotal) * 100) : 0;

            // Tentatives & Échecs
            $tentatives = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)->get();
            $totalTentatives = $tentatives->count();
            $echouees = $tentatives->where('statutTentative', 'ABANDONNEE')->count();

            // Difficultés non surmontées
            $nbDifficultes = DifficulteEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('statutDifficulteEtudiant', '!=', 'SURMONTEE')
                ->count();

            // Statut d'attention requise
            $needsAttention = ($echouees >= 3) || ($nbDifficultes >= 2) ||
                ($latestAnalysis && in_array($latestAnalysis['analysis']['performance_level'] ?? '', ['EN_DIFFICULTE', 'CRITIQUE'], true));

            return [
                'idUtilisateur' => $etudiant->idUtilisateur,
                'nom' => $etudiant->nomUtilisateur,
                'prenom' => $etudiant->prenomUtilisateur,
                'email' => $etudiant->email,
                'groupes' => $etudiant->groupes->pluck('nomGroupe')->toArray(),
                'progression' => $progPct,
                'total_tentatives' => $totalTentatives,
                'tentatives_echouees' => $echouees,
                'difficultes_actives' => $nbDifficultes,
                'needs_attention' => $needsAttention,
                'latest_analysis' => $latestAnalysis ? [
                    'id' => $latestAnalysis['id'],
                    'date' => $latestAnalysis['created_at'],
                    'status' => $latestAnalysis['status'],
                    'performance_level' => $latestAnalysis['analysis']['performance_level'] ?? 'NON_EVALUABLE',
                    'summary' => $latestAnalysis['analysis']['summary'] ?? null,
                    'provider' => $latestAnalysis['provider'] ?? null,
                ] : null,
            ];
        });

        // Filtrage en mémoire sur le statut d'analyse si demandé
        $statusFilter = $request->query('status');
        if ($statusFilter === 'ANALYZED') {
            $result = $result->filter(fn ($item) => !empty($item['latest_analysis']));
        } elseif ($statusFilter === 'PENDING') {
            $result = $result->filter(fn ($item) => empty($item['latest_analysis']));
        } elseif ($statusFilter === 'ATTENTION') {
            $result = $result->filter(fn ($item) => $item['needs_attention'] === true);
        }

        return response()->json([
            'success' => true,
            'message' => 'Étudiants récupérés avec succès.',
            'data' => $result->values(),
        ]);
    }

    /**
     * Prévisualiser les données pédagogiques réelles qui alimenteront le prompt IA.
     */
    public function previewData(int $id): JsonResponse
    {
        $etudiant = Utilisateur::where('idUtilisateur', $id)
            ->where('role', Utilisateur::ROLE_ETUDIANT)
            ->first();

        if (!$etudiant) {
            return response()->json([
                'success' => false,
                'message' => "Étudiant introuvable.",
            ], 404);
        }

        $data = $this->analysisService->collectStudentPedagogicalData($etudiant);
        $systemPrompt = $this->analysisService->buildSystemPrompt();

        return response()->json([
            'success' => true,
            'message' => "Données pédagogiques prêtes pour l'analyse IA.",
            'data' => [
                'pedagogical_data' => $data,
                'system_prompt_preview' => $systemPrompt,
                'provider_configured' => $this->analysisService->getProvider()->isConfigured(),
                'provider_name' => $this->analysisService->getProvider()->getProviderName(),
                'model_name' => $this->analysisService->getProvider()->getModelName(),
            ],
        ]);
    }

    /**
     * Déclencher manuellement l'analyse IA d'un étudiant.
     */
    public function analyze(Request $request, int $id): JsonResponse
    {
        $etudiant = Utilisateur::where('idUtilisateur', $id)
            ->where('role', Utilisateur::ROLE_ETUDIANT)
            ->first();

        if (!$etudiant) {
            return response()->json([
                'success' => false,
                'message' => "Étudiant introuvable.",
            ], 404);
        }

        $admin = $request->user();
        if (!$admin || $admin->role !== Utilisateur::ROLE_ADMIN) {
            return response()->json([
                'success' => false,
                'message' => "Accès non autorisé. Seul un administrateur peut déclencher une analyse IA.",
            ], 403);
        }

        // Permettre un flag explicite force_mock si l'admin le souhaite pour tester sans consommer de quota
        $forceMock = $request->boolean('force_mock', false);

        try {
            $analysisResult = $this->analysisService->analyzeStudent($etudiant, $admin, $forceMock);

            return response()->json([
                'success' => true,
                'message' => "Analyse pédagogique générée avec succès.",
                'data' => $analysisResult,
            ]);
        } catch (AIProviderException $e) {
            return response()->json([
                'success' => false,
                'message' => "Erreur du fournisseur d'IA : " . $e->getMessage(),
                'error_code' => 'AI_PROVIDER_ERROR',
            ], 502);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => "Une erreur inattendue est survenue lors de l'analyse : " . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Consulter l'historique complet des analyses pour un étudiant.
     */
    public function studentHistory(int $id): JsonResponse
    {
        $history = $this->analysisService->getRepository()->findByStudentId($id);

        return response()->json([
            'success' => true,
            'message' => "Historique des analyses récupéré.",
            'data' => $history,
        ]);
    }

    /**
     * Consulter une analyse passée par son identifiant.
     */
    public function showAnalysis(int $id): JsonResponse
    {
        $analysis = $this->analysisService->getRepository()->find($id);

        if (!$analysis) {
            return response()->json([
                'success' => false,
                'message' => "Analyse introuvable.",
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => "Analyse récupérée avec succès.",
            'data' => $analysis,
        ]);
    }
}
