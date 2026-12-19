<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Http\Resources\Etudiant\EtudiantChapitreResource;
use App\Http\Resources\Etudiant\EtudiantCoursResource;
use App\Http\Resources\Etudiant\EtudiantLeconResource;
use App\Models\ProgressionLecon;
use App\Models\ProgressionRessourcePdf;
use App\Services\AccessCodeService;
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
        private readonly AccessCodeService $accessCodeService,
        private readonly RessourceService $ressourceService,
        private readonly HistoriqueActiviteService $historiqueService,
    ) {
    }

    /**
     * Catalogue global des cours publiés (accessibles et verrouillés).
     * GET /api/etudiant/cours/catalogue
     */
    public function catalogue(Request $request): JsonResponse
    {
        $cours = $this->etudiantCoursService->getCatalogueGlobal($request->user());

        return response()->json([
            'cours' => $cours,
        ], 200);
    }

    /**
     * Fiche de présentation d'un cours du catalogue (même si verrouillé).
     * GET /api/etudiant/cours/{id}/presentation
     */
    public function presentation(Request $request, int $id): JsonResponse
    {
        $presentation = $this->etudiantCoursService->getCoursPresentation($id, $request->user());

        return response()->json([
            'cours' => $presentation,
        ], 200);
    }

    /**
     * Saisie et validation d'un code d'accès par l'étudiant sur un cours.
     * POST /api/etudiant/cours/{id}/code-acces
     */
    public function validerCodeAcces(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:4', 'max:64'],
        ], [
            'code.required' => 'Veuillez saisir un code d\'accès.',
        ]);

        $utilisation = $this->accessCodeService->validerCodeEtudiant(
            $request->user(),
            $id,
            $validated['code'],
            $request->ip()
        );

        return response()->json([
            'message' => 'Code d’accès validé. Le cours est désormais débloqué.',
            'utilisation' => [
                'idUtilisationCode' => $utilisation->idUtilisationCode,
                'idCours' => $utilisation->idCours,
                'dateUtilisation' => $utilisation->dateUtilisation?->toISOString(),
            ],
        ], 200);
    }

    public function index(Request $request): JsonResponse
    {
        $cours = $this->etudiantCoursService->getCoursAccessibles($request->user());

        return response()->json([
            'cours' => EtudiantCoursResource::collection($cours),
        ], 200);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $cours = $this->etudiantCoursService->getCoursDetails($id, $request->user());

        return response()->json([
            'cours' => new EtudiantCoursResource($cours),
        ], 200);
    }

    public function showChapitre(Request $request, int $id): JsonResponse
    {
        $chapitre = $this->etudiantCoursService->getChapitreDetails($id, $request->user());

        return response()->json([
            'chapitre' => new EtudiantChapitreResource($chapitre),
        ], 200);
    }

    public function showLecon(Request $request, int $id): JsonResponse
    {
        $lecon = $this->etudiantCoursService->getLeconDetails($id, $request->user());

        try {
            $this->historiqueService->lectureLecon(
                $request->user()->idUtilisateur,
                (int) $lecon->idLecon,
                (string) $lecon->titreLecon
            );
        } catch (Throwable $e) {
            Log::warning('Trace de lecture de leçon non enregistrée', ['message' => $e->getMessage()]);
        }

        $progression = ProgressionLecon::firstOrCreate(
            [
                'idUtilisateur' => $request->user()->idUtilisateur,
                'idLecon' => $lecon->idLecon,
            ],
            [
                'statutLecon' => ProgressionLecon::STATUT_EN_COURS,
                'pourcentage' => 10,
                'dateDebut' => now(),
            ]
        );

        return response()->json([
            'lecon' => new EtudiantLeconResource($lecon),
            'progression' => [
                'statutLecon' => $progression->statutLecon,
                'pourcentage' => $progression->pourcentage,
                'blocsCompletes' => $progression->blocsCompletesJson ?? [],
                'scoreVerification' => $progression->scoreVerification,
                'dateCompletion' => $progression->dateCompletion?->toISOString(),
            ],
        ], 200);
    }

    public function updateProgressionLecon(Request $request, int $id): JsonResponse
    {
        $lecon = $this->etudiantCoursService->getLeconDetails($id, $request->user());
        $validated = $request->validate([
            'statutLecon' => ['sometimes', 'string', 'in:NON_COMMENCE,EN_COURS,TERMINEE'],
            'pourcentage' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'blocsCompletes' => ['sometimes', 'array'],
            'blocsCompletes.*' => ['string', 'max:120'],
        ]);

        $progression = ProgressionLecon::firstOrNew([
            'idUtilisateur' => $request->user()->idUtilisateur,
            'idLecon' => $lecon->idLecon,
        ]);

        $statut = $validated['statutLecon'] ?? ($progression->statutLecon ?: ProgressionLecon::STATUT_EN_COURS);
        $pourcentage = isset($validated['pourcentage'])
            ? (float) $validated['pourcentage']
            : ($statut === ProgressionLecon::STATUT_TERMINEE ? 100.0 : (float) ($progression->pourcentage ?? 25.0));

        if ($statut === ProgressionLecon::STATUT_TERMINEE) {
            $pourcentage = 100.0;
        }

        $progression->fill([
            'statutLecon' => $statut,
            'pourcentage' => $pourcentage,
            'blocsCompletesJson' => $validated['blocsCompletes'] ?? $progression->blocsCompletesJson,
            'dateDebut' => $progression->dateDebut ?? now(),
            'dateCompletion' => $statut === ProgressionLecon::STATUT_TERMINEE ? ($progression->dateCompletion ?? now()) : null,
        ]);
        $progression->save();

        if ($lecon->idChapitre) {
            app(\App\Services\ParcoursPedagogiqueService::class)
                ->recalculerProgressionChapitre($request->user(), (int) $lecon->idChapitre);
        }

        return response()->json([
            'message' => 'Progression de la leçon enregistrée.',
            'progression' => [
                'statutLecon' => $progression->statutLecon,
                'pourcentage' => $progression->pourcentage,
                'blocsCompletes' => $progression->blocsCompletesJson ?? [],
                'scoreVerification' => $progression->scoreVerification,
                'dateCompletion' => $progression->dateCompletion?->toISOString(),
            ],
        ], 200);
    }

    public function verifierActiviteLecon(Request $request, int $id): JsonResponse
    {
        $lecon = $this->etudiantCoursService->getLeconDetails($id, $request->user());
        $validated = $request->validate([
            'blockId' => ['required', 'string', 'max:120'],
            'reponse' => ['required'],
        ]);

        $blocs = is_array($lecon->blocsInteractifs) ? $lecon->blocsInteractifs : [];
        $bloc = collect($blocs)->firstWhere('id', $validated['blockId']);
        if (! is_array($bloc)) {
            return response()->json(['message' => 'Bloc interactif introuvable dans cette leçon.'], 404);
        }

        $expected = $bloc['reponseAttendue'] ?? $bloc['correctIndex'] ?? null;
        $userAnswer = $validated['reponse'];
        $estCorrecte = false;

        if (is_numeric($expected) && is_numeric($userAnswer)) {
            $estCorrecte = (int) $expected === (int) $userAnswer;
        } elseif (is_string($expected) && is_string($userAnswer)) {
            $estCorrecte = mb_strtolower(trim($expected)) === mb_strtolower(trim($userAnswer));
        }

        $progression = ProgressionLecon::firstOrNew([
            'idUtilisateur' => $request->user()->idUtilisateur,
            'idLecon' => $lecon->idLecon,
        ]);
        $completed = is_array($progression->blocsCompletesJson) ? $progression->blocsCompletesJson : [];
        if ($estCorrecte && ! in_array($validated['blockId'], $completed, true)) {
            $completed[] = $validated['blockId'];
        }
        $progression->fill([
            'statutLecon' => $progression->statutLecon ?: ProgressionLecon::STATUT_EN_COURS,
            'blocsCompletesJson' => $completed,
            'dateDebut' => $progression->dateDebut ?? now(),
        ]);
        $progression->save();

        if ($lecon->idChapitre) {
            app(\App\Services\ParcoursPedagogiqueService::class)
                ->recalculerProgressionChapitre($request->user(), (int) $lecon->idChapitre);
        }

        return response()->json([
            'estCorrecte' => $estCorrecte,
            'explication' => $bloc['explication'] ?? null,
            'blocsCompletes' => $completed,
        ], 200);
    }

    public function getProgressionPdf(Request $request, int $id): JsonResponse
    {
        $ressource = $this->etudiantCoursService->getRessourceAccessible($id, $request->user());
        $prog = ProgressionRessourcePdf::where('idUtilisateur', $request->user()->idUtilisateur)
            ->where('idRessource', $ressource->idRessource)
            ->first();

        return response()->json([
            'progressionPdf' => [
                'idRessource' => $ressource->idRessource,
                'dernierePage' => $prog?->dernierePage ?? 1,
                'totalPages' => $prog?->totalPages ?? 1,
                'pourcentageLecture' => $prog?->pourcentageLecture ?? 0.0,
                'dateDerniereLecture' => $prog?->dateDerniereLecture?->toISOString(),
            ],
        ], 200);
    }

    public function updateProgressionPdf(Request $request, int $id): JsonResponse
    {
        $ressource = $this->etudiantCoursService->getRessourceAccessible($id, $request->user());
        $validated = $request->validate([
            'dernierePage' => ['required', 'integer', 'min:1', 'max:5000'],
            'totalPages' => ['required', 'integer', 'min:1', 'max:5000'],
        ]);

        $total = max(1, (int) $validated['totalPages']);
        $page = min($total, max(1, (int) $validated['dernierePage']));
        $pourcentage = round(($page / $total) * 100, 2);

        $prog = ProgressionRessourcePdf::updateOrCreate(
            [
                'idUtilisateur' => $request->user()->idUtilisateur,
                'idRessource' => $ressource->idRessource,
            ],
            [
                'dernierePage' => $page,
                'totalPages' => $total,
                'pourcentageLecture' => $pourcentage,
                'dateDerniereLecture' => now(),
            ]
        );

        return response()->json([
            'progressionPdf' => [
                'idRessource' => $ressource->idRessource,
                'dernierePage' => $prog->dernierePage,
                'totalPages' => $prog->totalPages,
                'pourcentageLecture' => $prog->pourcentageLecture,
                'dateDerniereLecture' => $prog->dateDerniereLecture?->toISOString(),
            ],
        ], 200);
    }

    public function downloadRessource(Request $request, int $id): BinaryFileResponse
    {
        $ressource = $this->etudiantCoursService->getRessourceAccessible($id, $request->user());

        if (! $request->boolean('inline') && $ressource->estTelechargeable === false) {
            abort(403, 'Le téléchargement direct de cette ressource est désactivé par l’enseignant.');
        }

        return $this->ressourceService->downloadFile($ressource, $request->boolean('inline'));
    }
}
