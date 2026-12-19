<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapitre;
use App\Models\EvaluationChapitre;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EvaluationChapitreController extends Controller
{
    public function show(int $idChapitre): JsonResponse
    {
        $chapitre = Chapitre::with('evaluation')->findOrFail($idChapitre);

        return response()->json([
            'success' => true,
            'data' => $chapitre->evaluation,
        ]);
    }

    public function upsert(Request $request, int $idChapitre): JsonResponse
    {
        Chapitre::findOrFail($idChapitre);

        $validated = $request->validate([
            'titreEvaluation' => ['required', 'string', 'max:200'],
            'descriptionEvaluation' => ['nullable', 'string'],
            'scoreMinimum' => ['nullable', 'numeric', 'between:0,10'],
            'dureeEstimeeMinutes' => ['nullable', 'integer', 'between:1,180'],
            'estPubliee' => ['nullable', 'boolean'],
            'questionsJson' => ['required', 'array', 'min:1'],
            'questionsJson.*.id' => ['required'],
            'questionsJson.*.enonce' => ['required', 'string'],
            'questionsJson.*.type' => ['required', 'string', 'in:QCM,VRAI_FAUX,TEXTE'],
            'questionsJson.*.bareme' => ['nullable', 'numeric', 'min:0.5'],
            'questionsJson.*.options' => ['nullable', 'array'],
            'questionsJson.*.reponseAttendue' => ['nullable', 'string'],
            'questionsJson.*.motsCles' => ['nullable', 'array'],
            'questionsJson.*.explication' => ['nullable', 'string'],
        ]);

        $evaluation = EvaluationChapitre::updateOrCreate(
            ['idChapitre' => $idChapitre],
            [
                'titreEvaluation' => $validated['titreEvaluation'],
                'descriptionEvaluation' => $validated['descriptionEvaluation'] ?? null,
                'scoreMinimum' => $validated['scoreMinimum'] ?? 5.0,
                'dureeEstimeeMinutes' => $validated['dureeEstimeeMinutes'] ?? 10,
                'questionsJson' => $validated['questionsJson'],
                'estPubliee' => $validated['estPubliee'] ?? true,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Évaluation du chapitre enregistrée avec succès.',
            'data' => $evaluation,
        ]);
    }
}
