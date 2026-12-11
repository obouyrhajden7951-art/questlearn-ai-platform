<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Http\Resources\Etudiant\EtudiantChapitreResource;
use App\Http\Resources\Etudiant\EtudiantCoursResource;
use App\Http\Resources\Etudiant\EtudiantLeconResource;
use App\Services\EtudiantCoursService;
use App\Services\RessourceService;
use App\Services\Statistics\HistoriqueActiviteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class EtudiantCoursController extends Controller
{
    public function __construct(
        private readonly EtudiantCoursService $etudiantCoursService,
        private readonly RessourceService $ressourceService,
        private readonly HistoriqueActiviteService $historiqueService,
    ) {
    }

    /**
     * List courses accessible to the authenticated student.
     *
     * GET /api/etudiant/cours
     */
    public function index(Request $request): JsonResponse
    {
        $cours = $this->etudiantCoursService->getCoursAccessibles($request->user());

        return response()->json([
            'cours' => EtudiantCoursResource::collection($cours),
        ], 200);
    }

    /**
     * Get detailed view of an authorized course.
     *
     * GET /api/etudiant/cours/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $cours = $this->etudiantCoursService->getCoursDetails($id, $request->user());

        return response()->json([
            'cours' => new EtudiantCoursResource($cours),
        ], 200);
    }

    /**
     * Get chapter details for an authorized student.
     *
     * GET /api/etudiant/chapitres/{id}
     */
    public function showChapitre(Request $request, int $id): JsonResponse
    {
        $chapitre = $this->etudiantCoursService->getChapitreDetails($id, $request->user());

        return response()->json([
            'chapitre' => new EtudiantChapitreResource($chapitre),
        ], 200);
    }

    /**
     * Get lesson details for an authorized student.
     *
     * GET /api/etudiant/lecons/{id}
     */
    public function showLecon(Request $request, int $id): JsonResponse
    {
        $lecon = $this->etudiantCoursService->getLeconDetails($id, $request->user());

        // Trace de lecture (visible dans l'historique étudiant et admin).
        // Un échec d'écriture ne doit jamais empêcher la consultation.
        try {
            $this->historiqueService->lectureLecon(
                $request->user()->idUtilisateur,
                (int) $lecon->idLecon,
                (string) $lecon->titreLecon
            );
        } catch (Throwable $e) {
            Log::warning('Trace de lecture de leçon non enregistrée', ['message' => $e->getMessage()]);
        }

        return response()->json([
            'lecon' => new EtudiantLeconResource($lecon),
        ], 200);
    }

    /**
     * Download or view a resource file securely for an authorized student.
     *
     * GET /api/etudiant/ressources/{id}/fichier
     */
    public function downloadRessource(Request $request, int $id): BinaryFileResponse
    {
        $ressource = $this->etudiantCoursService->getRessourceAccessible($id, $request->user());

        return $this->ressourceService->downloadFile($ressource);
    }
}
