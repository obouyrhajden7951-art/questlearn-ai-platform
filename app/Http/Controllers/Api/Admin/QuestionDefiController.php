<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreQuestionDefiRequest;
use App\Http\Resources\Admin\QuestionDefiResource;
use App\Http\Resources\Admin\OptionReponseResource;
use App\Models\QuestionDefi;
use App\Services\QuestionDefiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuestionDefiController extends Controller
{
    public function __construct(
        protected QuestionDefiService $questionService
    ) {}

    /**
     * Ajouter une question à un défi.
     */
    public function store(StoreQuestionDefiRequest $request, int $defiId): JsonResponse
    {
        $question = $this->questionService->createQuestion($defiId, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Question ajoutée avec succès au défi.',
            'data' => new QuestionDefiResource($question),
        ], 201);
    }

    /**
     * Modifier une question.
     */
    public function update(Request $request, int $questionId): JsonResponse
    {
        $data = $request->validate([
            'enonceQuestionDefi' => ['sometimes', 'required', 'string'],
            'typeQuestionDefi' => ['sometimes', 'required', 'in:' . implode(',', QuestionDefi::TYPES)],
            'baremeQuestionDefi' => ['sometimes', 'required', 'numeric', 'gt:0'],
            'ordreQuestionDefi' => ['sometimes', 'required', 'integer', 'min:1'],
            'criteresCorrection' => ['sometimes', 'nullable', 'array'],
            'explicationReponse' => ['sometimes', 'nullable', 'string'],
            'timestampVideoSecondes' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'langageCode' => ['sometimes', 'nullable', 'string', 'max:40'],
            'codeInitial' => ['sometimes', 'nullable', 'string'],
            'casTests' => ['sometimes', 'nullable', 'array'],
        ]);
        $question = $this->questionService->updateQuestion($questionId, $data);

        return response()->json([
            'success' => true,
            'message' => 'Question mise à jour avec succès.',
            'data' => new QuestionDefiResource($question),
        ]);
    }

    /**
     * Supprimer une question.
     */
    public function destroy(int $questionId): JsonResponse
    {
        $this->questionService->deleteQuestion($questionId);

        return response()->json([
            'success' => true,
            'message' => 'Question supprimée avec succès.',
        ]);
    }

    /**
     * Ajouter une option à une question.
     */
    public function addOption(Request $request, int $questionId): JsonResponse
    {
        $request->validate([
            'texteOptionReponse' => 'required|string',
            'estCorrecteOptionReponse' => 'nullable|boolean',
        ]);

        $option = $this->questionService->addOption($questionId, $request->all());

        return response()->json([
            'success' => true,
            'message' => 'Option de réponse ajoutée avec succès.',
            'data' => new OptionReponseResource($option),
        ], 201);
    }

    /**
     * Modifier une option de réponse.
     */
    public function updateOption(Request $request, int $optionId): JsonResponse
    {
        $data = $request->validate([
            'texteOptionReponse' => ['sometimes', 'required', 'string'],
            'estCorrecteOptionReponse' => ['sometimes', 'required', 'boolean'],
        ]);
        $option = $this->questionService->updateOption($optionId, $data);

        return response()->json([
            'success' => true,
            'message' => 'Option de réponse mise à jour avec succès.',
            'data' => new OptionReponseResource($option),
        ]);
    }

    /**
     * Supprimer une option de réponse.
     */
    public function destroyOption(int $optionId): JsonResponse
    {
        $this->questionService->deleteOption($optionId);

        return response()->json([
            'success' => true,
            'message' => 'Option de réponse supprimée avec succès.',
        ]);
    }
}
