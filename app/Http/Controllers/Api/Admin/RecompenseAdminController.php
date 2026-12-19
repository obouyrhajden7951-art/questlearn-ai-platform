<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\RegleRecompense;
use App\Services\RecompenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RecompenseAdminController extends Controller
{
    public function __construct(protected RecompenseService $recompenseService) {}

    public function index(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->recompenseService->adminIndex()]);
    }

    public function store(Request $request): JsonResponse
    {
        $regle = $this->recompenseService->creer($this->valider($request));

        return response()->json([
            'success' => true,
            'message' => 'Règle de récompense créée.',
            'data' => $regle,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $regle = RegleRecompense::findOrFail($id);
        $regle = $this->recompenseService->mettreAJour($regle, $this->valider($request, $regle));

        return response()->json([
            'success' => true,
            'message' => 'Règle de récompense mise à jour.',
            'data' => $regle,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->recompenseService->supprimer(RegleRecompense::findOrFail($id));

        return response()->json(['success' => true, 'message' => 'Règle de récompense supprimée.']);
    }

    private function valider(Request $request, ?RegleRecompense $regle = null): array
    {
        return $request->validate([
            'codeRegleRecompense' => [
                $regle ? 'sometimes' : 'required', 'string', 'max:64',
                Rule::unique('regle_recompense', 'codeRegleRecompense')->ignore($regle?->idRegleRecompense, 'idRegleRecompense'),
            ],
            'nomRegleRecompense' => [$regle ? 'sometimes' : 'required', 'string', 'max:120'],
            'typeRecompense' => [$regle ? 'sometimes' : 'required', 'string', 'in:'.implode(',', RegleRecompense::TYPES)],
            'codeRecompense' => ['nullable', 'string', 'max:64', 'exists:badge,codeBadge'],
            'montantEtoiles' => ['nullable', 'integer', 'between:1,50'],
            'conditionType' => [$regle ? 'sometimes' : 'required', 'string', 'in:'.implode(',', RegleRecompense::CONDITIONS)],
            'conditionIdSalle' => ['nullable', 'integer', 'exists:salle_jeu,idSalle'],
            'conditionIdDefi' => ['nullable', 'integer', 'exists:defi,idDefi'],
            'conditionIdChapitre' => ['nullable', 'integer', 'exists:chapitre,idChapitre'],
            'conditionScoreMin' => ['nullable', 'numeric', 'between:0,10'],
            'actif' => ['sometimes', 'boolean'],
        ]);
    }
}
