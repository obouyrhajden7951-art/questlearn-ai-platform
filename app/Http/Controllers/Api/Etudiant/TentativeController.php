<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Etudiant\StoreReponseRequest;
use App\Http\Resources\Etudiant\TentativeResource;
use App\Http\Resources\Etudiant\ReponseEtudiantResource;
use App\Services\Statistics\HistoriqueActiviteService;
use App\Services\TentativeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class TentativeController extends Controller
{
    public function __construct(
        protected TentativeService $tentativeService,
        protected HistoriqueActiviteService $historiqueService
    ) {}

    /** Trace l'activité dans l'historique visible par l'admin (sans jamais bloquer la réponse). */
    private function recordHistory(callable $record, int $idEtudiant): void
    {
        try {
            $record();
        } catch (Throwable $e) {
            Log::warning('Historique d\'activité non enregistré', [
                'idEtudiant' => $idEtudiant,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Démarrer ou reprendre une tentative sur un défi.
     */
    public function start(Request $request, int $idDefi): JsonResponse
    {
        $tentative = $this->tentativeService->demarrerTentative($request->user(), $idDefi);

        $this->recordHistory(
            fn () => $this->historiqueService->debutDefi(
                $request->user()->idUtilisateur,
                $tentative->idTentative,
                $tentative->idDefi,
                $tentative->defi?->idSalle
            ),
            $request->user()->idUtilisateur
        );

        return response()->json([
            'success' => true,
            'message' => 'Tentative initiée avec succès.',
            'data' => new TentativeResource($tentative),
        ], 200);
    }

    /**
     * Enregistrer une réponse à une question.
     */
    public function storeReponse(StoreReponseRequest $request, int $idTentative): JsonResponse
    {
        $reponse = $this->tentativeService->enregistrerReponse(
            $request->user(),
            $idTentative,
            (int) $request->input('idQuestion'),
            $request->input('idOption') !== null ? (int) $request->input('idOption') : null,
            $request->input('contenuReponseEtudiant')
        );

        return response()->json([
            'success' => true,
            'message' => 'Réponse enregistrée avec succès.',
            'data' => new ReponseEtudiantResource($reponse),
        ], 201);
    }

    /**
     * Clôturer et soumettre la tentative pour correction finale.
     */
    public function submit(Request $request, int $idTentative): JsonResponse
    {
        $tentative = $this->tentativeService->soumettreTentative($request->user(), $idTentative);

        $this->recordHistory(
            fn () => $this->historiqueService->finDefi(
                $request->user()->idUtilisateur,
                $tentative->idTentative,
                $tentative->idDefi,
                (string) $tentative->statutTentative,
                (float) $tentative->scoreTentative,
                $tentative->defi?->idSalle
            ),
            $request->user()->idUtilisateur
        );

        return response()->json([
            'success' => true,
            'message' => $tentative->isReussie()
                ? 'Félicitations ! Vous avez réussi ce défi.'
                : 'Défi non validé. Vous pourrez retenter votre chance.',
            'data' => new TentativeResource($tentative),
        ], 200);
    }

    /**
     * Historique des tentatives de l'étudiant.
     */
    public function index(Request $request): JsonResponse
    {
        $tentatives = $this->tentativeService->getHistorique($request->user(), $request->all());

        return response()->json([
            'success' => true,
            'message' => 'Historique des tentatives récupéré avec succès.',
            'data' => TentativeResource::collection($tentatives)->response()->getData(true),
        ]);
    }

    /**
     * Consulter les détails d'une tentative passée.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $tentative = $this->tentativeService->getTentativeDetails($request->user(), $id);

        return response()->json([
            'success' => true,
            'message' => 'Détails de la tentative récupérés avec succès.',
            'data' => new TentativeResource($tentative),
        ]);
    }
}
