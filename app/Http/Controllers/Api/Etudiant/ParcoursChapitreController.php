<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Http\Resources\Etudiant\EtudiantDefiResource;
use App\Services\ParcoursPedagogiqueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParcoursChapitreController extends Controller
{
    public function __construct(
        protected ParcoursPedagogiqueService $parcoursService
    ) {}

    public function parcoursCours(Request $request, int $idCours): JsonResponse
    {
        $data = $this->parcoursService->getParcoursCours($request->user(), $idCours);

        return response()->json([
            'success' => true,
            'message' => 'Parcours pédagogique du cours récupéré avec succès.',
            'data' => $data,
        ]);
    }

    public function showEvaluation(Request $request, int $idChapitre): JsonResponse
    {
        $data = $this->parcoursService->getEvaluationChapitre($request->user(), $idChapitre);

        return response()->json([
            'success' => true,
            'message' => 'Évaluation du chapitre récupérée avec succès.',
            'data' => $data,
        ]);
    }

    public function soumettreEvaluation(Request $request, int $idChapitre): JsonResponse
    {
        $validated = $request->validate([
            'reponses' => ['required', 'array', 'min:1'],
            'reponses.*.questionId' => ['required'],
            'reponses.*.optionId' => ['nullable'],
            'reponses.*.valeur' => ['nullable'],
            'reponses.*.texte' => ['nullable', 'string', 'max:5000'],
        ]);

        $res = $this->parcoursService->soumettreEvaluationChapitre(
            $request->user(),
            $idChapitre,
            $validated['reponses']
        );

        return response()->json([
            'success' => true,
            'message' => $res['resultat']->estReussi
                ? 'Évaluation validée avec succès !'
                : 'Évaluation soumise. Le score minimum n’est pas encore atteint.',
            'data' => $res,
        ]);
    }

    public function escapeGame(Request $request, int $idChapitre): JsonResponse
    {
        $data = $this->parcoursService->accederEscapeGameChapitre($request->user(), $idChapitre);
        $data['defis'] = EtudiantDefiResource::collection($data['defis']);

        return response()->json([
            'success' => true,
            'message' => 'Espace Escape Game du chapitre débloqué.',
            'data' => $data,
        ]);
    }

    public function terminerChapitre(Request $request, int $idChapitre): JsonResponse
    {
        $data = $this->parcoursService->terminerChapitre($request->user(), $idChapitre);

        return response()->json([
            'success' => true,
            'message' => $data['salleDebloquee']
                ? 'Chapitre terminé ! La salle de jeu associée est maintenant débloquée.'
                : 'Chapitre marqué comme terminé.',
            'data' => $data,
        ]);
    }
}
