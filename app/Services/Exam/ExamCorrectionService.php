<?php

namespace App\Services\Exam;

use App\Models\OptionExamen;
use App\Models\QuestionExamen;
use App\Models\ReponseExamen;
use App\Models\SoumissionExamen;
use Illuminate\Support\Facades\DB;

class ExamCorrectionService
{
    public function __construct(
        protected AIProviderInterface $aiProvider
    ) {}

    /**
     * Corrige automatiquement les questions de type QCM de manière déterministe.
     */
    public function corrigerAutomatiquementQcm(SoumissionExamen $soumission): void
    {
        $soumission->loadMissing('reponses.question.options');

        foreach ($soumission->reponses as $reponse) {
            $question = $reponse->question;
            if (! $question || $question->typeQuestion !== QuestionExamen::TYPE_QCM) {
                continue;
            }

            $score = 0.0;
            if ($reponse->idOptionExamen) {
                $option = OptionExamen::find($reponse->idOptionExamen);
                if ($option && $option->estCorrecte) {
                    $score = (float) $question->baremeQuestion;
                }
            }

            $reponse->update([
                'scoreObtenu'           => $score,
                'scoreProposeIA'        => $score,
                'justificationIA'       => 'Correction automatique déterministe (QCM).',
                'statutCorrection'      => ReponseExamen::STATUT_VALIDEE,
                'commentaireEnseignant' => $reponse->commentaireEnseignant ?? 'Correction automatique validée.',
            ]);
        }
    }

    /**
     * Demande à l'IA une proposition de correction pour les réponses ouvertes (TEXTE, CODE, etc.).
     * La proposition de l'IA n'est JAMAIS une note officielle.
     */
    public function demanderCorrectionIA(SoumissionExamen $soumission): SoumissionExamen
    {
        // D'abord s'assurer que les QCM sont corrigés
        $this->corrigerAutomatiquementQcm($soumission);

        $soumission->loadMissing('reponses.question');

        DB::transaction(function () use ($soumission): void {
            $totalPropose = 0.0;

            foreach ($soumission->reponses as $reponse) {
                $question = $reponse->question;
                if (! $question) {
                    continue;
                }

                // Pour les QCM déjà corrigés, on cumule simplement le score
                if ($question->typeQuestion === QuestionExamen::TYPE_QCM) {
                    $totalPropose += (float) ($reponse->scoreObtenu ?? 0.0);
                    continue;
                }

                // Évaluation par l'IA pour les réponses ouvertes
                $evaluation = $this->aiProvider->evaluerReponse(
                    enonce: $question->enonceQuestion,
                    reponse: (string) $reponse->texteReponse,
                    bareme: (float) $question->baremeQuestion,
                    criteres: $question->criteresCorrection,
                    reponseAttendue: $question->reponseAttendue
                );

                $scorePropose = (float) $evaluation['scorePropose'];
                $totalPropose += $scorePropose;

                $reponse->update([
                    'scoreProposeIA'   => $scorePropose,
                    'justificationIA'  => $evaluation['justification'],
                    'statutCorrection' => ReponseExamen::STATUT_PROPOSEE_IA,
                ]);
            }

            $soumission->update([
                'scoreProposeIA'   => round($totalPropose, 2),
                'statutSoumission' => SoumissionExamen::STATUT_EN_CORRECTION,
            ]);
        });

        return $soumission->fresh(['reponses.question']);
    }
}
