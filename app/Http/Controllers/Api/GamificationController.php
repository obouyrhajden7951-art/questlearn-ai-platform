<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\Defi;
use App\Models\ObtentionBadge;
use App\Models\ProgressionEtudiant;
use App\Models\Tentative;
use App\Models\TransactionXP;
use App\Models\Utilisateur;
use App\Services\BadgeService;
use App\Services\XPService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GamificationController extends Controller
{
    public function __construct(
        protected XPService $xpService,
        protected BadgeService $badgeService,
    ) {}

    public function studentXp(Request $request): JsonResponse
    {
        return $this->xpTotalResponse($request->user());
    }

    public function adminXp(int $id): JsonResponse
    {
        return $this->xpTotalResponse($this->chargerEtudiant($id));
    }

    public function studentHistorique(Request $request): JsonResponse
    {
        return $this->historiqueResponse($request, $request->user());
    }

    public function adminHistorique(Request $request, int $id): JsonResponse
    {
        return $this->historiqueResponse($request, $this->chargerEtudiant($id));
    }

    public function studentCatalogue(Request $request): JsonResponse
    {
        return $this->catalogueResponse($request->user());
    }

    public function adminBadges(int $id): JsonResponse
    {
        return $this->badgesObtenusResponse($this->chargerEtudiant($id));
    }

    public function studentBadgesObtenus(Request $request): JsonResponse
    {
        return $this->badgesObtenusResponse($request->user());
    }

    public function studentStatistiques(Request $request): JsonResponse
    {
        return $this->statistiquesResponse($request->user());
    }

    public function adminStatistiques(int $id): JsonResponse
    {
        return $this->statistiquesResponse($this->chargerEtudiant($id));
    }

    private function xpTotalResponse(Utilisateur $etudiant): JsonResponse
    {
        $derniereTransaction = TransactionXP::where('idUtilisateur', $etudiant->idUtilisateur)
            ->orderByDesc('dateTransactionXP')
            ->orderByDesc('idTransactionXP')
            ->value('dateTransactionXP');

        return response()->json([
            'success' => true,
            'message' => 'Solde XP récupéré avec succès.',
            'data' => [
                'totalXP' => $this->xpService->calculerTotalXP((int) $etudiant->idUtilisateur),
                'nombreTransactions' => TransactionXP::where('idUtilisateur', $etudiant->idUtilisateur)->count(),
                'dateDerniereTransaction' => $derniereTransaction,
            ],
        ]);
    }

    private function historiqueResponse(Request $request, Utilisateur $etudiant): JsonResponse
    {
        $filters = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $transactions = $this->xpService->getHistoriqueXP($etudiant, (int) ($filters['per_page'] ?? 15));

        return response()->json([
            'success' => true,
            'message' => 'Historique XP récupéré avec succès.',
            'data' => [
                'items' => $transactions->getCollection()->map(fn (TransactionXP $transaction): array => [
                    'idTransactionXP' => (int) $transaction->idTransactionXP,
                    'montantXP' => (int) $transaction->montantXP,
                    'motif' => $transaction->motif,
                    'regleXP' => $transaction->regle ? [
                        'code' => $transaction->regle->codeRegleXP,
                        'nom' => $transaction->regle->nomRegleXP,
                    ] : null,
                    'date' => $transaction->dateTransactionXP?->toISOString(),
                ])->values(),
                'pagination' => [
                    'current_page' => $transactions->currentPage(),
                    'per_page' => $transactions->perPage(),
                    'last_page' => $transactions->lastPage(),
                    'total' => $transactions->total(),
                ],
            ],
        ]);
    }

    private function catalogueResponse(Utilisateur $etudiant): JsonResponse
    {
        $obtentions = ObtentionBadge::where('idUtilisateur', $etudiant->idUtilisateur)
            ->with('badge:idBadge')
            ->get()
            ->keyBy('idBadge');
        $catalogue = Badge::where('actif', true)
            ->orderBy('idBadge')
            ->get(['idBadge', 'codeBadge', 'nomBadge', 'descriptionBadge', 'iconeBadge', 'categorieBadge'])
            ->map(fn (Badge $badge): array => [
                'idBadge' => (int) $badge->idBadge,
                'code' => $badge->codeBadge,
                'nom' => $badge->nomBadge,
                'description' => $badge->descriptionBadge,
                'icone' => $badge->iconeBadge,
                'categorie' => $badge->categorieBadge,
                'obtenu' => $obtentions->has($badge->idBadge),
                'dateObtention' => $obtentions->get($badge->idBadge)?->dateObtention?->toISOString(),
            ])->values();

        return response()->json([
            'success' => true,
            'message' => 'Catalogue des badges récupéré avec succès.',
            'data' => $catalogue,
        ]);
    }

    private function badgesObtenusResponse(Utilisateur $etudiant): JsonResponse
    {
        $obtentions = ObtentionBadge::where('idUtilisateur', $etudiant->idUtilisateur)
            ->with('badge:idBadge,codeBadge,nomBadge,descriptionBadge,iconeBadge,categorieBadge')
            ->orderByDesc('dateObtention')
            ->orderByDesc('idObtentionBadge')
            ->get()
            ->map(fn (ObtentionBadge $obtention): array => [
                'badge' => $obtention->badge ? [
                    'idBadge' => (int) $obtention->badge->idBadge,
                    'code' => $obtention->badge->codeBadge,
                    'nom' => $obtention->badge->nomBadge,
                    'description' => $obtention->badge->descriptionBadge,
                    'icone' => $obtention->badge->iconeBadge,
                    'categorie' => $obtention->badge->categorieBadge,
                ] : null,
                'dateObtention' => $obtention->dateObtention?->toISOString(),
                'contexte' => $obtention->contexteObtention,
            ])->values();

        return response()->json([
            'success' => true,
            'message' => 'Badges obtenus récupérés avec succès.',
            'data' => $obtentions,
        ]);
    }

    private function statistiquesResponse(Utilisateur $etudiant): JsonResponse
    {
        $badgesActifs = Badge::where('actif', true);
        $nombreBadgesActifs = (clone $badgesActifs)->count();
        $nombreBadgesObtenusActifs = ObtentionBadge::where('idUtilisateur', $etudiant->idUtilisateur)
            ->whereIn('idBadge', (clone $badgesActifs)->select('idBadge'))
            ->count();
        $defisReussisDistincts = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('statutTentative', Tentative::STATUT_REUSSIE)
            ->whereHas('defi', fn ($query) => $query->where('statutValidation', Defi::STATUT_VALIDE))
            ->distinct()
            ->count('idDefi');

        return response()->json([
            'success' => true,
            'message' => 'Statistiques de gamification récupérées avec succès.',
            'data' => [
                'totalXP' => $this->xpService->calculerTotalXP((int) $etudiant->idUtilisateur),
                'nombreBadgesObtenus' => ObtentionBadge::where('idUtilisateur', $etudiant->idUtilisateur)->count(),
                'nombreBadgesDisponibles' => max(0, $nombreBadgesActifs - $nombreBadgesObtenusActifs),
                'nombreDefisReussisDistincts' => $defisReussisDistincts,
                'nombreSallesTerminees' => ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
                    ->where('statutProgressionEtudiant', ProgressionEtudiant::STATUT_TERMINEE)
                    ->distinct()
                    ->count('idSalle'),
                'nombreParcoursTermines' => count($this->badgeService->getParcoursTermines($etudiant)),
            ],
        ]);
    }

    private function chargerEtudiant(int $id): Utilisateur
    {
        return Utilisateur::whereKey($id)
            ->where('role', Utilisateur::ROLE_ETUDIANT)
            ->firstOrFail();
    }
}
