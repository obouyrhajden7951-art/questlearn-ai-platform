<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Models\Lecon;
use App\Services\EtudiantCoursService;
use App\Services\EtudiantDefiService;
use App\Services\EtudiantGroupeAccesService;
use App\Services\Rag\RagServiceClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class RagStudentHelpController extends Controller
{
    public function __construct(
        private readonly EtudiantCoursService $coursService,
        private readonly EtudiantDefiService $defiService,
        private readonly EtudiantGroupeAccesService $groupAccess,
        private readonly RagServiceClient $ragClient,
    ) {}

    /** Assistance RAG contextuelle pendant l'étude d'une leçon (isolée au cours/chapitre autorisé). */
    public function lessonHelp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'idLecon' => ['required', 'integer', 'exists:lecon,idLecon'],
            'question' => ['required', 'string', 'min:3', 'max:1500'],
        ]);

        $lecon = $this->coursService->getLeconDetails((int) $validated['idLecon'], $request->user());
        $chapitre = $lecon->chapitre;
        $groups = $this->groupAccess->getGroupesActifsCoherents($request->user());
        $groupIds = $groups->pluck('idGroupe')->map(static fn ($id): int => (int) $id)->all();

        try {
            $res = $this->ragClient->chat([
                'request_id' => (string) Str::uuid(),
                'allowed_course_ids' => [(int) $chapitre->idCours],
                'allowed_group_ids' => $groupIds,
                'chapter_id' => (int) $chapitre->idChapitre,
                'question' => "Concernant la leçon « {$lecon->titreLecon} » : ".$validated['question'],
                'history' => [],
                'max_sources' => 4,
                'max_context_chars' => 8000,
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'answer' => $res['answer'] ?? '',
                    'sources' => $res['sources'] ?? [],
                ],
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Assistant RAG temporairement indisponible.',
                'data' => [
                    'answer' => "Le service RAG local n'est pas joignable pour le moment. Relis le résumé et les blocs clés de « {$lecon->titreLecon} ».",
                    'sources' => [],
                ],
            ], 200);
        }
    }

    /** Aide RAG guidée pendant un défi Escape Game sans jamais révéler la solution. */
    public function challengeHelp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'idDefi' => ['required', 'integer', 'exists:defi,idDefi'],
            'question' => ['required', 'string', 'min:3', 'max:1500'],
        ]);

        $defi = $this->defiService->getDefiDetails($request->user(), (int) $validated['idDefi']);
        $chapitre = $defi->salle?->chapitre;
        if (! $chapitre) {
            return response()->json([
                'success' => true,
                'data' => [
                    'answer' => "Concentre-toi sur l'énoncé du défi et utilise éventuellement les indices gradués.",
                    'sources' => [],
                ],
            ]);
        }

        $this->coursService->verifyCourseAccess((int) $chapitre->idCours, $request->user());
        $groups = $this->groupAccess->getGroupesActifsCoherents($request->user());
        $groupIds = $groups->pluck('idGroupe')->map(static fn ($id): int => (int) $id)->all();

        try {
            $res = $this->ragClient->chat([
                'request_id' => (string) Str::uuid(),
                'allowed_course_ids' => [(int) $chapitre->idCours],
                'allowed_group_ids' => $groupIds,
                'chapter_id' => (int) $chapitre->idChapitre,
                'question' => "Guide l'étudiant sans jamais donner la réponse finale directe. Défi : « {$defi->titreDefi} ». Demande de l'étudiant : ".$validated['question'],
                'history' => [],
                'max_sources' => 4,
                'max_context_chars' => 8000,
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'answer' => $res['answer'] ?? '',
                    'sources' => $res['sources'] ?? [],
                ],
            ]);
        } catch (Throwable) {
            return response()->json([
                'success' => false,
                'message' => 'Assistant RAG temporairement indisponible.',
                'data' => [
                    'answer' => "L'assistant RAG est temporairement hors ligne. Consulte les rappels de cours du chapitre « {$chapitre->titreChapitre} ».",
                    'sources' => [],
                ],
            ], 200);
        }
    }
}
