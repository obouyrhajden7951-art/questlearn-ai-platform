<?php

namespace App\Services;

use App\Exceptions\InvalidOptionException;
use App\Models\OptionReponse;
use App\Models\QuestionDefi;
use App\Models\ReponseEtudiant;
use App\Models\Tentative;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class DefiCorrectionService
{
    /**
     * Corrige un QCM à partir de l'option persistée, jamais d'un score client.
     * Le barème RG-92 est fixe : 10, 5, puis 2 points pour une réponse juste.
     *
     * @return array{estCorrecte: bool, pointsObtenus: int}
     */
    public function corrigerReponse(QuestionDefi $question, ?int $idOption, int $numeroEssai): array
    {
        if ($question->typeQuestionDefi !== QuestionDefi::TYPE_QCM || $idOption === null) {
            throw new UnprocessableEntityHttpException('Seules les réponses QCM avec une option sont prises en charge.');
        }

        $option = OptionReponse::where('idQuestion', $question->idQuestion)
            ->where('idOption', $idOption)
            ->first();

        if (!$option) {
            throw new InvalidOptionException("L'option {$idOption} n'appartient pas à la question {$question->idQuestion}.");
        }

        $estCorrecte = (bool) $option->estCorrecteOptionReponse;
        $points = match (true) {
            !$estCorrecte => 0,
            $numeroEssai === 1 => 10,
            $numeroEssai === 2 => 5,
            default => 2,
        };

        return [
            'estCorrecte' => $estCorrecte,
            'pointsObtenus' => $points,
        ];
    }

    /**
     * RG-93 à RG-96 : total des points divisé par le nombre total de réponses.
     *
     * @return array{pointsTotal: float, nbEssais: int, scoreSur10: float, estReussie: bool}
     */
    public function calculerScoreTentative(Tentative $tentative): array
    {
        $defi = $tentative->defi()->first();
        if (!$defi) {
            throw new UnprocessableEntityHttpException('Le défi de cette tentative est introuvable.');
        }

        $reponses = ReponseEtudiant::where('idTentative', $tentative->idTentative)->get();
        $nbEssais = $reponses->count();
        if ($nbEssais === 0) {
            throw new UnprocessableEntityHttpException('Une tentative doit contenir au moins une réponse avant sa clôture.');
        }

        // Les points issus du barème RG sont entiers : la somme est exacte.
        $pointsTotal = $reponses->sum(fn (ReponseEtudiant $reponse): int => (int) $reponse->pointsObtenus);
        // Une question sans réponse compte zéro.
        $sansReponse = max(0, $defi->questions()->count() - $reponses->unique('idQuestion')->count());
        $scoreSur10 = round($pointsTotal / ($nbEssais + $sansReponse), 2, PHP_ROUND_HALF_UP);

        return [
            'pointsTotal' => (float) $pointsTotal,
            'nbEssais' => $nbEssais,
            'scoreSur10' => $scoreSur10,
            'estReussie' => $scoreSur10 >= (float) $defi->scoreMinimum,
        ];
    }
}
