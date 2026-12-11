<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreQuestionTestRequest;
use App\Http\Requests\Admin\StoreTestPositionnementRequest;
use App\Http\Requests\Admin\UpdateQuestionTestRequest;
use App\Http\Requests\Admin\UpdateTestPositionnementRequest;
use App\Http\Requests\Admin\ValiderDiagnosticRequest;
use App\Services\Statistics\HistoriqueActiviteService;
use App\Http\Resources\Positionnement\QuestionTestResource;
use App\Http\Resources\Positionnement\ResultatPositionnementResource;
use App\Http\Resources\Positionnement\TestPositionnementResource;
use App\Models\OptionTest;
use App\Models\QuestionTest;
use App\Models\ResultatPositionnement;
use App\Models\TestPositionnement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AdminPositionnementController extends Controller
{
    /**
     * Liste des tests de positionnement.
     */
    public function index(): AnonymousResourceCollection
    {
        $tests = TestPositionnement::with(['groupe', 'cours', 'questions'])
            ->withCount('resultats')
            ->orderBy('idTest', 'desc')
            ->get();

        return TestPositionnementResource::collection($tests);
    }

    /**
     * Création d'un test de positionnement.
     */
    public function store(StoreTestPositionnementRequest $request): JsonResponse
    {
        $test = TestPositionnement::create($request->validated());
        $test->load(['groupe', 'cours', 'questions']);

        return response()->json([
            'message' => 'Test de positionnement créé avec succès.',
            'data' => new TestPositionnementResource($test),
        ], 201);
    }

    /**
     * Consultation détaillée d'un test avec ses questions et options complètes.
     */
    public function show(int $id): JsonResponse
    {
        $test = TestPositionnement::with(['groupe', 'cours', 'questions.options'])->find($id);

        if (!$test) {
            return response()->json(['message' => 'Test de positionnement introuvable.'], 404);
        }

        return response()->json([
            'data' => new TestPositionnementResource($test),
        ]);
    }

    /**
     * Modification d'un test de positionnement.
     */
    public function update(UpdateTestPositionnementRequest $request, int $id): JsonResponse
    {
        $test = TestPositionnement::find($id);

        if (!$test) {
            return response()->json(['message' => 'Test de positionnement introuvable.'], 404);
        }

        $test->update($request->validated());
        $test->load(['groupe', 'cours', 'questions']);

        return response()->json([
            'message' => 'Test de positionnement mis à jour avec succès.',
            'data' => new TestPositionnementResource($test),
        ]);
    }

    /**
     * Suppression d'un test de positionnement.
     */
    public function destroy(int $id): JsonResponse
    {
        $test = TestPositionnement::find($id);

        if (!$test) {
            return response()->json(['message' => 'Test de positionnement introuvable.'], 404);
        }

        if ($test->resultats()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer un test contenant déjà des résultats d\'étudiants.',
            ], 422);
        }

        $test->delete();

        return response()->json(['message' => 'Test de positionnement supprimé avec succès.']);
    }

    /**
     * Ajout d'une question à un test.
     */
    public function storeQuestion(StoreQuestionTestRequest $request, int $id): JsonResponse
    {
        $test = TestPositionnement::find($id);

        if (!$test) {
            return response()->json(['message' => 'Test de positionnement introuvable.'], 404);
        }

        $validated = $request->validated();
        $optionsData = $validated['options'] ?? [];
        unset($validated['options']);

        $question = DB::transaction(function () use ($test, $validated, $optionsData) {
            $validated['idTest'] = $test->idTest;
            $nouvelleQuestion = QuestionTest::create($validated);

            if (!empty($optionsData)) {
                foreach ($optionsData as $opt) {
                    OptionTest::create([
                        'idQuestionTest' => $nouvelleQuestion->idQuestionTest,
                        'texteOptionTest' => $opt['texteOptionTest'],
                        'estCorrecteOptionTest' => (bool) ($opt['estCorrecteOptionTest'] ?? false),
                    ]);
                }
            }

            return $nouvelleQuestion->load('options');
        });

        return response()->json([
            'message' => 'Question ajoutée avec succès.',
            'data' => new QuestionTestResource($question),
        ], 201);
    }

    /**
     * Modification d'une question et de ses options.
     */
    public function updateQuestion(UpdateQuestionTestRequest $request, int $id, int $questionId): JsonResponse
    {
        $question = QuestionTest::where('idTest', $id)->where('idQuestionTest', $questionId)->first();

        if (!$question) {
            return response()->json(['message' => 'Question introuvable pour ce test.'], 404);
        }

        $validated = $request->validated();
        $optionsData = $validated['options'] ?? null;
        unset($validated['options']);

        $question = DB::transaction(function () use ($question, $validated, $optionsData) {
            $question->update($validated);

            if ($optionsData !== null) {
                // Reconstruire ou mettre à jour les options
                $question->options()->delete();
                foreach ($optionsData as $opt) {
                    OptionTest::create([
                        'idQuestionTest' => $question->idQuestionTest,
                        'texteOptionTest' => $opt['texteOptionTest'],
                        'estCorrecteOptionTest' => (bool) ($opt['estCorrecteOptionTest'] ?? false),
                    ]);
                }
            }

            return $question->fresh('options');
        });

        return response()->json([
            'message' => 'Question mise à jour avec succès.',
            'data' => new QuestionTestResource($question),
        ]);
    }

    /**
     * Suppression d'une question si elle n'est pas liée à des réponses existantes.
     */
    public function destroyQuestion(int $id, int $questionId): JsonResponse
    {
        $question = QuestionTest::where('idTest', $id)->where('idQuestionTest', $questionId)->first();

        if (!$question) {
            return response()->json(['message' => 'Question introuvable pour ce test.'], 404);
        }

        if ($question->reponses()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer une question ayant déjà des réponses enregistrées.',
            ], 422);
        }

        $question->delete();

        return response()->json(['message' => 'Question supprimée avec succès.']);
    }

    /**
     * Liste des résultats des étudiants pour un test donné.
     */
    public function results(int $id): JsonResponse
    {
        $test = TestPositionnement::find($id);

        if (!$test) {
            return response()->json(['message' => 'Test de positionnement introuvable.'], 404);
        }

        $resultats = ResultatPositionnement::with(['utilisateur', 'test'])
            ->where('idTest', $id)
            ->orderBy('datePassage', 'desc')
            ->get();

        return response()->json([
            'test' => [
                'idTest' => $test->idTest,
                'titre' => $test->titreTestPositionnement,
                'baremeTotal' => (float) $test->baremeTotal(),
            ],
            'resultats' => ResultatPositionnementResource::collection($resultats),
        ], 200, [], JSON_PRESERVE_ZERO_FRACTION);
    }

    /**
     * Consultation des résultats détaillés d'un étudiant pour un test donné.
     */
    public function studentResult(int $id, int $studentId): JsonResponse
    {
        $resultat = ResultatPositionnement::with(['utilisateur', 'test.questions', 'reponses.question', 'reponses.option'])
            ->where('idTest', $id)
            ->where('idUtilisateur', $studentId)
            ->first();

        if (!$resultat) {
            return response()->json(['message' => 'Résultat introuvable pour cet étudiant et ce test.'], 404);
        }

        return response()->json([
            'data' => new ResultatPositionnementResource($resultat),
        ], 200, [], JSON_PRESERVE_ZERO_FRACTION);
    }

    /**
     * Valider ou réviser le diagnostic d'un étudiant.
     *
     * Le score et le niveau estimé calculés par le système ne sont jamais
     * modifiés : seuls le statut de validation, le commentaire admin, le
     * validateur et la date sont écrits. Re-soumettre le même statut est refusé.
     */
    public function validerDiagnostic(ValiderDiagnosticRequest $request, int $id, int $studentId): JsonResponse
    {
        $test = TestPositionnement::find($id);

        if (!$test) {
            return response()->json(['message' => 'Test de positionnement introuvable.'], 404);
        }

        $resultat = ResultatPositionnement::where('idTest', $id)
            ->where('idUtilisateur', $studentId)
            ->first();

        if (!$resultat) {
            return response()->json(['message' => 'Résultat introuvable pour cet étudiant et ce test.'], 404);
        }

        $nouveauStatut = (string) $request->validated('statutValidation');
        $actuelStatut = $resultat->statutValidation ?? ResultatPositionnement::STATUT_EN_ATTENTE;

        if ($actuelStatut === $nouveauStatut) {
            return response()->json([
                'message' => 'Ce diagnostic a déjà le statut demandé.',
            ], 422);
        }

        $resultat->statutValidation = $nouveauStatut;
        if (array_key_exists('commentaireAdmin', $request->validated())) {
            $resultat->commentaireAdmin = $request->validated('commentaireAdmin');
        }
        $resultat->idAdminValidateur = $request->user()->idUtilisateur;
        $resultat->dateValidationDiagnostic = now();
        $resultat->save();

        app(HistoriqueActiviteService::class)->validationDiagnostic(
            (int) $request->user()->idUtilisateur,
            (int) $studentId,
            (int) $id,
            $nouveauStatut
        );

        return response()->json([
            'message' => $nouveauStatut === ResultatPositionnement::STATUT_VALIDE
                ? 'Diagnostic validé avec succès.'
                : 'Diagnostic révisé avec succès.',
            'data' => new ResultatPositionnementResource(
                $resultat->fresh(['utilisateur', 'validateur', 'test'])
            ),
        ], 200, [], JSON_PRESERVE_ZERO_FRACTION);
    }
}
