<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CleJeu;
use App\Models\Utilisateur;
use App\Services\CleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CleAdminController extends Controller
{
    public function __construct(protected CleService $cleService) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->cleService->adminIndex(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $cle = $this->cleService->creerCle($this->valider($request));

        return response()->json([
            'success' => true,
            'message' => 'Clé créée avec succès.',
            'data' => $cle,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $cle = CleJeu::findOrFail($id);
        $cle = $this->cleService->mettreAJourCle($cle, $this->valider($request, $cle));

        return response()->json([
            'success' => true,
            'message' => 'Clé mise à jour avec succès.',
            'data' => $cle,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $cle = CleJeu::findOrFail($id);
        $this->cleService->supprimerCle($cle);

        return response()->json([
            'success' => true,
            'message' => 'Clé supprimée avec succès.',
        ]);
    }

    /** Attribution manuelle d'une clé à un étudiant. */
    public function attribuer(Request $request, int $id): JsonResponse
    {
        $cle = CleJeu::findOrFail($id);
        $validated = $request->validate([
            'idUtilisateur' => ['required', 'integer', 'exists:utilisateur,idUtilisateur'],
            'motif' => ['nullable', 'string', 'max:255'],
        ]);

        $etudiant = Utilisateur::findOrFail($validated['idUtilisateur']);
        $obtention = $this->cleService->attribuerManuellement(
            $request->user(),
            $cle,
            $etudiant,
            $validated['motif'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'Clé attribuée à l’étudiant.',
            'data' => [
                'idObtention' => $obtention->idObtention,
                'idCle' => $obtention->idCle,
                'idUtilisateur' => $obtention->idUtilisateur,
                'dateObtention' => $obtention->dateObtention?->toIso8601String(),
            ],
        ], 201);
    }

    private function valider(Request $request, ?CleJeu $cle = null): array
    {
        return $request->validate([
            'codeCle' => [
                $cle ? 'sometimes' : 'required',
                'string',
                'max:64',
                Rule::unique('cle_jeu', 'codeCle')->ignore($cle?->idCle, 'idCle'),
            ],
            'nomCle' => [$cle ? 'sometimes' : 'required', 'string', 'max:120'],
            'descriptionCle' => ['nullable', 'string'],
            'iconeCle' => ['nullable', 'string', 'max:255'],
            'conditionType' => ['sometimes', 'string', 'in:'.implode(',', CleJeu::CONDITIONS)],
            'conditionIdSalle' => ['nullable', 'integer', 'exists:salle_jeu,idSalle'],
            'conditionIdDefi' => ['nullable', 'integer', 'exists:defi,idDefi'],
            'conditionIdChapitre' => ['nullable', 'integer', 'exists:chapitre,idChapitre'],
            'conditionScoreMin' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'actif' => ['sometimes', 'boolean'],
        ]);
    }
}
