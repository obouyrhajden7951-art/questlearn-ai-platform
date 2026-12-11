<?php

namespace App\Services\Positionnement;

use App\Models\OptionTest;
use App\Models\QuestionTest;
use App\Models\ReponseTest;
use App\Models\ResultatPositionnement;
use App\Models\TestPositionnement;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PositionnementCorrectionService
{
    /**
     * Corrige et enregistre la soumission d'un test de positionnement.
     *
     * @param  TestPositionnement  $test
     * @param  Utilisateur  $etudiant
     * @param  array  $reponses  Format: [ ['idQuestionTest' => 1, 'idOptionTest' => 2, 'contenuReponseTest' => null], ... ]
     * @return ResultatPositionnement
     *
     * @throws InvalidArgumentException
     */
    public function corriger(TestPositionnement $test, Utilisateur $etudiant, array $reponses): ResultatPositionnement
    {
        // 1. Vérification d'unicité : un seul résultat par étudiant par test (contrainte uq_resultat_utilisateur_test)
        $dejaPasse = ResultatPositionnement::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('idTest', $test->idTest)
            ->exists();

        if ($dejaPasse) {
            throw new InvalidArgumentException("Vous avez déjà complété ce test de positionnement.");
        }

        // 2. Récupération des questions du test
        $questions = $test->questions()->with('options')->get()->keyBy('idQuestionTest');

        if ($questions->isEmpty()) {
            throw new InvalidArgumentException("Ce test ne comporte aucune question.");
        }

        // 3. Calcul du barème total possible
        $pointsPossibles = (float) $questions->sum('baremeQuestionTest');
        if ($pointsPossibles <= 0) {
            throw new InvalidArgumentException("Le barème total du test doit être supérieur à zéro.");
        }

        // 4. Indexer les réponses envoyées par question
        $reponsesParQuestion = [];
        foreach ($reponses as $item) {
            if (!isset($item['idQuestionTest'])) {
                continue;
            }
            $reponsesParQuestion[$item['idQuestionTest']] = $item;
        }

        // 5. Correction déterministe et préparation des entités de réponse
        $pointsObtenus = 0.0;
        $lignesReponses = [];

        foreach ($questions as $idQuestion => $question) {
            $repData = $reponsesParQuestion[$idQuestion] ?? null;

            $idOption = $repData['idOptionTest'] ?? null;
            $texte = $repData['contenuReponseTest'] ?? null;
            $estCorrecte = null;

            if ($question->typeQuestionTest === QuestionTest::TYPE_QCM) {
                if ($idOption !== null) {
                    /** @var OptionTest|null $optionChoisie */
                    $optionChoisie = $question->options->firstWhere('idOptionTest', (int) $idOption);

                    if (!$optionChoisie) {
                        throw new InvalidArgumentException("L'option sélectionnée (#{$idOption}) n'appartient pas à la question (#{$idQuestion}).");
                    }

                    $estCorrecte = (bool) $optionChoisie->estCorrecteOptionTest;
                    if ($estCorrecte) {
                        $pointsObtenus += (float) $question->baremeQuestionTest;
                    }
                } else {
                    $estCorrecte = false;
                }
            } else {
                // Questions de type TEXTE ou AUTRE : correction déterministe impossible sans règles manuelles
                // Ne pas considérer comme correcte arbitrairement. estCorrecteReponseTest reste NULL.
                $estCorrecte = null;
            }

            $lignesReponses[] = [
                'idQuestionTest' => $idQuestion,
                'idOptionTest' => $idOption,
                'contenuReponseTest' => $texte,
                'estCorrecteReponseTest' => $estCorrecte,
            ];
        }

        // 6. Vérifier si des questions inconnues ou étrangères ont été soumises
        foreach (array_keys($reponsesParQuestion) as $idSoumis) {
            if (!$questions->has($idSoumis)) {
                throw new InvalidArgumentException("La question #{$idSoumis} n'appartient pas à ce test de positionnement.");
            }
        }

        // 7. Calcul du pourcentage et du niveau estimé
        $pourcentage = round(($pointsObtenus / $pointsPossibles) * 100.0, 2);
        $niveauEstime = $this->determinerNiveau($pourcentage);

        // 8. Persistance atomique via Transaction SQL
        return DB::transaction(function () use ($etudiant, $test, $pointsObtenus, $niveauEstime, $lignesReponses) {
            $resultat = ResultatPositionnement::create([
                'idUtilisateur' => $etudiant->idUtilisateur,
                'idTest' => $test->idTest,
                'scoreResultatPositionnement' => round($pointsObtenus, 2),
                'niveauEstime' => $niveauEstime,
                'datePassage' => now(),
            ]);

            foreach ($lignesReponses as $ligne) {
                ReponseTest::create([
                    'idResultat' => $resultat->idResultat,
                    'idQuestionTest' => $ligne['idQuestionTest'],
                    'idOptionTest' => $ligne['idOptionTest'],
                    'contenuReponseTest' => $ligne['contenuReponseTest'],
                    'estCorrecteReponseTest' => $ligne['estCorrecteReponseTest'],
                ]);
            }

            return $resultat->load(['reponses.question', 'reponses.option', 'test']);
        });
    }

    /**
     * Détermine le niveau estimé selon les seuils configurés.
     */
    public function determinerNiveau(float $pourcentage): string
    {
        $debutantMax = (float) config('positionnement.seuils.debutant_max', 39.0);
        $intermediaireMax = (float) config('positionnement.seuils.intermediaire_max', 69.0);

        if ($pourcentage <= $debutantMax) {
            return ResultatPositionnement::NIVEAU_DEBUTANT;
        }

        if ($pourcentage <= $intermediaireMax) {
            return ResultatPositionnement::NIVEAU_INTERMEDIAIRE;
        }

        return ResultatPositionnement::NIVEAU_AVANCE;
    }
}
