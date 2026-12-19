<?php

namespace App\Services;

use App\Exceptions\InvalidOptionException;
use App\Models\Defi;
use App\Models\OptionReponse;
use App\Models\QuestionDefi;
use App\Models\ReponseEtudiant;
use App\Models\Tentative;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class DefiCorrectionService
{
    /**
     * Corrige une réponse selon le type de question (QCM, VRAI_FAUX, TEXTE/OUVERT,
     * ASSOCIATION, VIDEO_INTERACTIVE, DEBUG/CODE) sans jamais faire confiance au client.
     *
     * @return array{estCorrecte: bool, pointsObtenus: float, representation: string}
     */
    public function corrigerReponseDetaillee(
        QuestionDefi $question,
        ?int $idOption,
        ?string $contenuReponse,
        int $numeroEssai
    ): array {
        $type = $question->typeQuestionDefi;

        // 1. Questions à options (QCM, VRAI_FAUX à options, VIDEO_INTERACTIVE à options)
        if ($idOption !== null || $type === QuestionDefi::TYPE_QCM) {
            $res = $this->corrigerReponse($question, $idOption, $numeroEssai);
            $option = OptionReponse::where('idOption', $idOption)->first();

            return [
                'estCorrecte' => $res['estCorrecte'],
                'pointsObtenus' => (float) $res['pointsObtenus'],
                'representation' => $option?->texteOptionReponse ?? (string) $contenuReponse,
            ];
        }

        $baremeEssai = match (true) {
            $numeroEssai === 1 => 10.0,
            $numeroEssai === 2 => 5.0,
            default => 2.0,
        };

        // 2. Vrai / Faux sans option dédiée
        if ($type === QuestionDefi::TYPE_VRAI_FAUX) {
            $val = mb_strtolower(trim((string) $contenuReponse));
            if ($val === '' || ! in_array($val, ['vrai', 'true', '1', 'faux', 'false', '0'], true)) {
                throw new UnprocessableEntityHttpException('Réponse Vrai/Faux invalide.');
            }
            $normStudent = in_array($val, ['vrai', 'true', '1'], true) ? 'vrai' : 'faux';
            $criteres = is_array($question->criteresCorrection) ? $question->criteresCorrection : [];
            $expectedRaw = mb_strtolower(trim((string) ($criteres['reponseAttendue'] ?? 'vrai')));
            $normExpected = in_array($expectedRaw, ['vrai', 'true', '1'], true) ? 'vrai' : 'faux';

            $estCorrecte = $normStudent === $normExpected;

            return [
                'estCorrecte' => $estCorrecte,
                'pointsObtenus' => $estCorrecte ? $baremeEssai : 0.0,
                'representation' => $normStudent === 'vrai' ? 'Vrai' : 'Faux',
            ];
        }

        // 3. Questions ouvertes (TEXTE) avec critères explicites
        if ($type === QuestionDefi::TYPE_TEXTE || $type === QuestionDefi::TYPE_AUTRE) {
            $texte = trim((string) $contenuReponse);
            if ($texte === '') {
                throw new UnprocessableEntityHttpException('Veuillez saisir une réponse texte.');
            }

            $criteres = is_array($question->criteresCorrection) ? $question->criteresCorrection : [];
            $motsCles = array_values(array_filter(array_map(
                static fn ($m): string => mb_strtolower(trim((string) $m)),
                (array) ($criteres['motsCles'] ?? $criteres['criteres'] ?? [])
            )));
            $minLen = (int) ($criteres['longueurMinimale'] ?? 10);
            $ratioMin = (float) ($criteres['ratioMinimum'] ?? 0.6);

            if (mb_strlen($texte) < $minLen) {
                return [
                    'estCorrecte' => false,
                    'pointsObtenus' => 0.0,
                    'representation' => $texte,
                ];
            }

            $lower = mb_strtolower($texte);
            $exactExpected = isset($criteres['reponseExacte']) ? mb_strtolower(trim((string) $criteres['reponseExacte'])) : null;

            if ($exactExpected !== null && $exactExpected !== '') {
                $estCorrecte = $lower === $exactExpected;

                return [
                    'estCorrecte' => $estCorrecte,
                    'pointsObtenus' => $estCorrecte ? $baremeEssai : 0.0,
                    'representation' => $texte,
                ];
            }

            if ($motsCles === []) {
                // Si une réponse attendue de référence existe dans contenuConfiguration (ex: format OUVERTE),
                // vérifier via CloudflareAIClient structuré avec schéma strict, sans jamais accepter aveuglément.
                $defiConfig = $question->defi?->contenuConfiguration;
                $referenceAnswer = is_array($defiConfig)
                    ? ($defiConfig['reponseAttendue'][(string) $question->idQuestion] ?? $defiConfig['reponseAttendue'] ?? null)
                    : null;

                if (is_string($referenceAnswer) && trim($referenceAnswer) !== '') {
                    $cfClient = app(\App\Services\AI\CloudflareAIClient::class);
                    if ($cfClient->isConfigured()) {
                        try {
                            $eval = $cfClient->generateJSON(
                                "Question: {$question->enonceQuestionDefi}\nRéponse attendue (critères): {$referenceAnswer}\nRéponse étudiant: {$texte}",
                                [
                                    'type' => 'object',
                                    'required' => ['estCorrecte', 'justification'],
                                    'properties' => [
                                        'estCorrecte' => ['type' => 'boolean'],
                                        'justification' => ['type' => 'string'],
                                    ],
                                ]
                            );
                            $estCorrecte = (bool) ($eval['estCorrecte'] ?? false);

                            return [
                                'estCorrecte' => $estCorrecte,
                                'pointsObtenus' => $estCorrecte ? $baremeEssai : 0.0,
                                'representation' => $texte,
                            ];
                        } catch (\Throwable) {
                            return [
                                'estCorrecte' => false,
                                'pointsObtenus' => 0.0,
                                'representation' => $texte,
                            ];
                        }
                    }
                }

                // Aucun critère explicite configuré => refus d'auto-validation aveugle
                return [
                    'estCorrecte' => false,
                    'pointsObtenus' => 0.0,
                    'representation' => $texte,
                ];
            }

            $matched = 0;
            foreach ($motsCles as $kw) {
                if (str_contains($lower, $kw)) {
                    $matched++;
                }
            }
            $ratio = $matched / count($motsCles);
            $estCorrecte = $ratio >= $ratioMin;

            return [
                'estCorrecte' => $estCorrecte,
                'pointsObtenus' => $estCorrecte ? round($baremeEssai * min(1.0, $ratio / max(0.01, $ratioMin)), 2) : round($baremeEssai * $ratio * 0.4, 2),
                'representation' => $texte,
            ];
        }

        // 4. Jeux d'association (ASSOCIATION) : JSON { "pairs": [{"gauche": "...", "droite": "..."}] }
        if ($type === QuestionDefi::TYPE_ASSOCIATION) {
            $decoded = json_decode((string) $contenuReponse, true);
            $studentPairs = is_array($decoded) ? ($decoded['paires'] ?? $decoded['pairs'] ?? $decoded) : [];
            if (! is_array($studentPairs) || $studentPairs === []) {
                throw new UnprocessableEntityHttpException('Veuillez associer les éléments avant de soumettre.');
            }

            $criteres = is_array($question->criteresCorrection) ? $question->criteresCorrection : [];
            $expectedPairs = $criteres['paires'] ?? $question->defi?->contenuConfiguration['paires'] ?? [];
            if (! is_array($expectedPairs) || $expectedPairs === []) {
                throw new UnprocessableEntityHttpException('Aucune paire attendue configurée pour cette question.');
            }

            $expectedMap = [];
            foreach ($expectedPairs as $pair) {
                if (is_array($pair)) {
                    $g = mb_strtolower(trim((string) ($pair['gauche'] ?? $pair['element'] ?? $pair['term'] ?? '')));
                    $d = mb_strtolower(trim((string) ($pair['droite'] ?? $pair['cible'] ?? $pair['definition'] ?? '')));
                    if ($g !== '') {
                        $expectedMap[$g] = $d;
                    }
                }
            }

            $good = 0;
            foreach ($studentPairs as $key => $val) {
                if (is_array($val)) {
                    $g = mb_strtolower(trim((string) ($val['gauche'] ?? $val['element'] ?? '')));
                    $d = mb_strtolower(trim((string) ($val['droite'] ?? $val['cible'] ?? '')));
                } else {
                    $g = mb_strtolower(trim((string) $key));
                    $d = mb_strtolower(trim((string) $val));
                }
                if ($g !== '' && isset($expectedMap[$g]) && $expectedMap[$g] === $d) {
                    $good++;
                }
            }

            $total = max(1, count($expectedMap));
            $ratio = $good / $total;
            $estCorrecte = $ratio >= 0.8;

            return [
                'estCorrecte' => $estCorrecte,
                'pointsObtenus' => round($baremeEssai * $ratio, 2),
                'representation' => (string) $contenuReponse,
            ];
        }

        // 5. Défis de programmation (DEBUG) : vérification par assertions/patterns et sorties attendues
        if ($type === QuestionDefi::TYPE_DEBUG) {
            $code = trim((string) $contenuReponse);
            if ($code === '') {
                throw new UnprocessableEntityHttpException('Veuillez proposer une correction ou solution de code.');
            }

            $casTests = is_array($question->casTests) ? $question->casTests : [];
            $criteres = is_array($question->criteresCorrection) ? $question->criteresCorrection : [];
            $assertions = $casTests !== [] ? $casTests : (array) ($criteres['assertions'] ?? []);

            if ($assertions === []) {
                // Au minimum vérifier les mots-clés attendus dans la correction
                $motsCles = (array) ($criteres['motsCles'] ?? []);
                if ($motsCles === []) {
                    throw new UnprocessableEntityHttpException('Aucun cas de test ou critère configuré pour ce défi de code.');
                }
                $passed = 0;
                foreach ($motsCles as $token) {
                    if (str_contains($code, (string) $token)) {
                        $passed++;
                    }
                }
                $ratio = $passed / count($motsCles);

                return [
                    'estCorrecte' => $ratio >= 0.8,
                    'pointsObtenus' => round($baremeEssai * $ratio, 2),
                    'representation' => $code,
                ];
            }

            $passed = 0;
            foreach ($assertions as $test) {
                if (is_string($test)) {
                    if (str_contains($code, $test)) {
                        $passed++;
                    }
                    continue;
                }
                if (! is_array($test)) {
                    continue;
                }
                $mustContain = $test['contient'] ?? $test['mustContain'] ?? null;
                $mustNotContain = $test['neContientPas'] ?? $test['mustNotContain'] ?? null;
                $regex = $test['regex'] ?? null;

                $ok = true;
                if (is_string($mustContain) && $mustContain !== '' && ! str_contains($code, $mustContain)) {
                    $ok = false;
                }
                if (is_string($mustNotContain) && $mustNotContain !== '' && str_contains($code, $mustNotContain)) {
                    $ok = false;
                }
                if (is_string($regex) && $regex !== '' && @preg_match($regex, $code) !== 1) {
                    $ok = false;
                }
                if ($ok) {
                    $passed++;
                }
            }

            $ratio = $passed / max(1, count($assertions));
            $estCorrecte = $ratio >= 0.8;

            return [
                'estCorrecte' => $estCorrecte,
                'pointsObtenus' => round($baremeEssai * $ratio, 2),
                'representation' => $code,
            ];
        }

        throw new UnprocessableEntityHttpException("Type de question non pris en charge : {$type}.");
    }

    /**
     * Corrige un QCM à partir de l'option persistée, jamais d'un score client.
     * Le barème RG-92 est fixe : 10, 5, puis 2 points pour une réponse juste.
     *
     * @return array{estCorrecte: bool, pointsObtenus: int}
     */
    public function corrigerReponse(QuestionDefi $question, ?int $idOption, int $numeroEssai): array
    {
        if (! in_array($question->typeQuestionDefi, [QuestionDefi::TYPE_QCM, QuestionDefi::TYPE_VRAI_FAUX, QuestionDefi::TYPE_VIDEO_INTERACTIVE], true) || $idOption === null) {
            throw new UnprocessableEntityHttpException('Une option valide est obligatoire pour cette question.');
        }

        $option = OptionReponse::where('idQuestion', $question->idQuestion)
            ->where('idOption', $idOption)
            ->first();

        if (! $option) {
            throw new InvalidOptionException("L'option {$idOption} n'appartient pas à la question {$question->idQuestion}.");
        }

        $estCorrecte = (bool) $option->estCorrecteOptionReponse;
        $points = match (true) {
            ! $estCorrecte => 0,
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
        if (! $defi) {
            throw new UnprocessableEntityHttpException('Le défi de cette tentative est introuvable.');
        }

        $reponses = ReponseEtudiant::where('idTentative', $tentative->idTentative)->get();
        $nbEssais = $reponses->count();
        if ($nbEssais === 0) {
            throw new UnprocessableEntityHttpException('Une tentative doit contenir au moins une réponse avant sa clôture.');
        }

        $pointsTotal = $reponses->sum(fn (ReponseEtudiant $reponse): float => (float) $reponse->pointsObtenus);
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
