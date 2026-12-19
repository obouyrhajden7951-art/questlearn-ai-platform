<?php

namespace App\Services;

use App\Models\Defi;
use App\Models\QuestionDefi;
use App\Models\OptionReponse;
use App\Exceptions\QuestionOrderConflictException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class QuestionDefiService
{
    public function __construct(protected DefiService $defiService) {}

    /**
     * Ajouter une question à un défi.
     */
    public function createQuestion(int $idDefi, array $data): QuestionDefi
    {
        $defi = Defi::find($idDefi);
        if (!$defi) {
            throw new NotFoundHttpException("Défi non trouvé.");
        }

        $ordre = (int) $data['ordreQuestionDefi'];
        if ($ordre < 1) {
            throw new UnprocessableEntityHttpException("L'ordre de la question doit être supérieur ou égal à 1.");
        }

        $bareme = (float) $data['baremeQuestionDefi'];
        if ($bareme <= 0) {
            throw new UnprocessableEntityHttpException("Le barème d'une question doit être strictement supérieur à 0.");
        }

        // Vérifier l'unicité (idDefi, ordreQuestionDefi)
        if (QuestionDefi::where('idDefi', $idDefi)->where('ordreQuestionDefi', $ordre)->exists()) {
            throw new QuestionOrderConflictException("Une question avec l'ordre {$ordre} existe déjà dans ce défi.");
        }

        return DB::transaction(function () use ($defi, $data, $ordre, $bareme) {
            $this->defiService->verifierAbsenceHistoriquePourModification((int) $defi->idDefi);
            $question = QuestionDefi::create([
                'idDefi' => $defi->idDefi,
                'enonceQuestionDefi' => $data['enonceQuestionDefi'],
                'typeQuestionDefi' => $data['typeQuestionDefi'],
                'baremeQuestionDefi' => $bareme,
                'ordreQuestionDefi' => $ordre,
                'criteresCorrection' => $data['criteresCorrection'] ?? null,
                'explicationReponse' => $data['explicationReponse'] ?? null,
                'notionLiee' => $data['notionLiee'] ?? null,
                'timestampVideoSecondes' => $data['timestampVideoSecondes'] ?? null,
                'langageCode' => $data['langageCode'] ?? null,
                'codeInitial' => $data['codeInitial'] ?? null,
                'casTests' => $data['casTests'] ?? null,
            ]);

            // Options éventuelles passées à la création
            if (!empty($data['options']) && is_array($data['options'])) {
                foreach ($data['options'] as $optionData) {
                    OptionReponse::create([
                        'idQuestion' => $question->idQuestion,
                        'texteOptionReponse' => $optionData['texteOptionReponse'],
                        'estCorrecteOptionReponse' => (bool) ($optionData['estCorrecteOptionReponse'] ?? false),
                    ]);
                }
            }

            $this->defiService->markPendingValidation($defi->idDefi);

            return $question->load('options');
        });
    }

    /**
     * Modifier une question.
     */
    public function updateQuestion(int $idQuestion, array $data): QuestionDefi
    {
        $questionExistante = QuestionDefi::find($idQuestion);
        if (!$questionExistante) {
            throw new NotFoundHttpException("Question non trouvée.");
        }

        return DB::transaction(function () use ($idQuestion, $data): QuestionDefi {
            $question = QuestionDefi::whereKey($idQuestion)->lockForUpdate()->firstOrFail();
            $this->defiService->verifierAbsenceHistoriquePourModification((int) $question->idDefi);

            if (isset($data['baremeQuestionDefi'])) {
                $bareme = (float) $data['baremeQuestionDefi'];
                if ($bareme <= 0) {
                    throw new UnprocessableEntityHttpException("Le barème d'une question doit être strictement supérieur à 0.");
                }
                $question->baremeQuestionDefi = $bareme;
            }

            if (isset($data['ordreQuestionDefi'])) {
                $nouvelOrdre = (int) $data['ordreQuestionDefi'];
                if ($nouvelOrdre < 1) {
                    throw new UnprocessableEntityHttpException("L'ordre de la question doit être supérieur ou égal à 1.");
                }

                if ($nouvelOrdre !== $question->ordreQuestionDefi) {
                    $conflit = QuestionDefi::where('idDefi', $question->idDefi)
                        ->where('ordreQuestionDefi', $nouvelOrdre)
                        ->where('idQuestion', '!=', $question->idQuestion)
                        ->exists();

                    if ($conflit) {
                        throw new QuestionOrderConflictException("Une question avec l'ordre {$nouvelOrdre} existe déjà dans ce défi.");
                    }
                    $question->ordreQuestionDefi = $nouvelOrdre;
                }
            }

            if (isset($data['enonceQuestionDefi'])) {
                $question->enonceQuestionDefi = $data['enonceQuestionDefi'];
            }

            if (isset($data['typeQuestionDefi'])) {
                $question->typeQuestionDefi = $data['typeQuestionDefi'];
            }
            foreach (['criteresCorrection', 'explicationReponse', 'notionLiee', 'timestampVideoSecondes', 'langageCode', 'codeInitial', 'casTests'] as $extraField) {
                if (array_key_exists($extraField, $data)) {
                    $question->{$extraField} = $data[$extraField];
                }
            }

            $question->save();
            $this->defiService->markPendingValidation($question->idDefi);

            return $question->fresh('options');
        }, 3);
    }

    /**
     * Supprimer une question.
     */
    public function deleteQuestion(int $idQuestion): void
    {
        $question = QuestionDefi::find($idQuestion);
        if (!$question) {
            throw new NotFoundHttpException("Question non trouvée.");
        }

        DB::transaction(function () use ($question) {
            $this->defiService->verifierAbsenceHistoriquePourModification((int) $question->idDefi);
            $question->options()->delete();
            $question->delete();
            $this->defiService->markPendingValidation($question->idDefi);
        });
    }

    /**
     * Ajouter une option de réponse à une question.
     */
    public function addOption(int $idQuestion, array $data): OptionReponse
    {
        $question = QuestionDefi::find($idQuestion);
        if (!$question) {
            throw new NotFoundHttpException("Question non trouvée.");
        }

        return DB::transaction(function () use ($question, $data) {
            $this->defiService->verifierAbsenceHistoriquePourModification((int) $question->idDefi);
            $option = OptionReponse::create([
                'idQuestion' => $question->idQuestion,
                'texteOptionReponse' => $data['texteOptionReponse'],
                'estCorrecteOptionReponse' => (bool) ($data['estCorrecteOptionReponse'] ?? false),
            ]);
            $this->defiService->markPendingValidation($question->idDefi);

            return $option;
        });
    }

    /**
     * Modifier une option de réponse.
     */
    public function updateOption(int $idOption, array $data): OptionReponse
    {
        $option = OptionReponse::find($idOption);
        if (!$option) {
            throw new NotFoundHttpException("Option de réponse non trouvée.");
        }

        $idDefi = (int) $option->question->idDefi;
        DB::transaction(function () use ($option, $data, $idDefi) {
            $this->defiService->verifierAbsenceHistoriquePourModification($idDefi);
            if (isset($data['texteOptionReponse'])) {
                $option->texteOptionReponse = $data['texteOptionReponse'];
            }
            if (array_key_exists('estCorrecteOptionReponse', $data)) {
                $option->estCorrecteOptionReponse = (bool) $data['estCorrecteOptionReponse'];
            }
            $option->save();
            $this->defiService->markPendingValidation($idDefi);
        });

        return $option;
    }

    /**
     * Supprimer une option de réponse.
     */
    public function deleteOption(int $idOption): void
    {
        $option = OptionReponse::find($idOption);
        if (!$option) {
            throw new NotFoundHttpException("Option de réponse non trouvée.");
        }

        $idDefi = (int) $option->question->idDefi;
        DB::transaction(function () use ($option, $idDefi) {
            $this->defiService->verifierAbsenceHistoriquePourModification($idDefi);
            $option->delete();
            $this->defiService->markPendingValidation($idDefi);
        });
    }
}
