<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Models\Defi;
use App\Services\EquipeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EquipeController extends Controller
{
    public function __construct(protected EquipeService $equipeService) {}

    public function index(Request $request): JsonResponse
    {
        $idDefi = $request->integer('idDefi') ?: null;

        return response()->json([
            'success' => true,
            'message' => 'Équipes de l’étudiant récupérées.',
            'data' => $this->equipeService->mesEquipes($request->user(), $idDefi),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'idDefi' => ['required', 'integer', 'exists:defi,idDefi'],
            'nomEquipe' => ['required', 'string', 'max:120'],
            'tailleMax' => ['nullable', 'integer', 'between:2,10'],
        ]);

        $defi = Defi::findOrFail($validated['idDefi']);
        $equipe = $this->equipeService->creer(
            $request->user(),
            $defi,
            $validated['nomEquipe'],
            isset($validated['tailleMax']) ? (int) $validated['tailleMax'] : null
        );

        return response()->json([
            'success' => true,
            'message' => 'Équipe créée avec succès.',
            'data' => $equipe,
        ], 201);
    }

    public function rejoindre(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'codeInvitation' => ['required', 'string', 'max:12'],
        ]);

        $equipe = $this->equipeService->rejoindre($request->user(), $validated['codeInvitation']);

        return response()->json([
            'success' => true,
            'message' => 'Équipe rejointe avec succès.',
            'data' => $equipe,
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->equipeService->details($request->user(), $id),
        ]);
    }

    public function quitter(Request $request, int $id): JsonResponse
    {
        $this->equipeService->quitter($request->user(), $id);

        return response()->json([
            'success' => true,
            'message' => 'Vous avez quitté l’équipe.',
        ]);
    }
}
