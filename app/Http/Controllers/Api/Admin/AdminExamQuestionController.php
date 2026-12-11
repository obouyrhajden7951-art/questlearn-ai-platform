<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreQuestionExamenRequest;
use App\Http\Requests\Admin\UpdateQuestionExamenRequest;
use App\Http\Resources\Exam\QuestionExamenResource;
use App\Models\Examen;
use App\Models\OptionExamen;
use App\Models\QuestionExamen;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdminExamQuestionController extends Controller
{
    public function store(StoreQuestionExamenRequest $request, int $idExamen): JsonResponse
    {
        $examen = Examen::find($idExamen);

        if (! $examen) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Examen non trouvé.',
            ], 404);
        }

        $data = $request->validated();

        $question = DB::transaction(function () use ($data, $examen): QuestionExamen {
            $ordre = $data['ordreQuestion'] ?? ($examen->questions()->max('ordreQuestion') + 1);

            $question = QuestionExamen::create([
                'idExamen'           => $examen->idExamen,
                'enonceQuestion'     => $data['enonceQuestion'],
                'typeQuestion'       => $data['typeQuestion'],
                'baremeQuestion'     => $data['baremeQuestion'],
                'ordreQuestion'      => $ordre,
                'criteresCorrection' => $data['criteresCorrection'] ?? null,
                'reponseAttendue'    => $data['reponseAttendue'] ?? null,
            ]);

            if ($question->typeQuestion === QuestionExamen::TYPE_QCM && ! empty($data['options'])) {
                foreach ($data['options'] as $idx => $opt) {
                    OptionExamen::create([
                        'idQuestionExamen' => $question->idQuestionExamen,
                        'texteOption'      => $opt['texteOption'],
                        'estCorrecte'      => (bool) ($opt['estCorrecte'] ?? false),
                        'ordreOption'      => $opt['ordreOption'] ?? ($idx + 1),
                    ]);
                }
            }

            return $question;
        });

        return response()->json([
            'statut'  => 'succes',
            'message' => 'Question ajoutée avec succès.',
            'donnees' => new QuestionExamenResource($question->load('options')),
        ], 201, [], JSON_PRESERVE_ZERO_FRACTION);
    }

    public function update(UpdateQuestionExamenRequest $request, int $idExamen, int $questionId): JsonResponse
    {
        $question = QuestionExamen::where('idExamen', $idExamen)
            ->where('idQuestionExamen', $questionId)
            ->first();

        if (! $question) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Question non trouvée.',
            ], 404);
        }

        $data = $request->validated();

        DB::transaction(function () use ($question, $data): void {
            $question->update(collect($data)->except('options')->toArray());

            if (isset($data['options']) && is_array($data['options'])) {
                // Remplacer ou synchroniser les options
                $question->options()->delete();
                foreach ($data['options'] as $idx => $opt) {
                    OptionExamen::create([
                        'idQuestionExamen' => $question->idQuestionExamen,
                        'texteOption'      => $opt['texteOption'],
                        'estCorrecte'      => (bool) ($opt['estCorrecte'] ?? false),
                        'ordreOption'      => $opt['ordreOption'] ?? ($idx + 1),
                    ]);
                }
            }
        });

        return response()->json([
            'statut'  => 'succes',
            'message' => 'Question mise à jour avec succès.',
            'donnees' => new QuestionExamenResource($question->fresh('options')),
        ], 200, [], JSON_PRESERVE_ZERO_FRACTION);
    }

    public function destroy(int $idExamen, int $questionId): JsonResponse
    {
        $question = QuestionExamen::where('idExamen', $idExamen)
            ->where('idQuestionExamen', $questionId)
            ->first();

        if (! $question) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Question non trouvée.',
            ], 404);
        }

        DB::transaction(function () use ($question): void {
            $question->options()->delete();
            $question->reponses()->delete();
            $question->delete();
        });

        return response()->json([
            'statut'  => 'succes',
            'message' => 'Question supprimée avec succès.',
        ]);
    }
}
