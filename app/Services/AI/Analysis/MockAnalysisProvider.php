<?php

namespace App\Services\AI\Analysis;

class MockAnalysisProvider implements AIProviderInterface
{
    protected string $model = 'mock-pedagogical-v1';

    public function isConfigured(): bool
    {
        return true;
    }

    public function getProviderName(): string
    {
        return 'mock';
    }

    public function getModelName(): string
    {
        return $this->model;
    }

    public function analyze(string $systemPrompt, array $pedagogicalData): array
    {
        $etudiant = $pedagogicalData['etudiant'] ?? [];
        $nom = trim(($etudiant['prenom'] ?? '') . ' ' . ($etudiant['nom'] ?? 'Étudiant'));
        $evaluations = $pedagogicalData['evaluations'] ?? [];
        $totalTentatives = $evaluations['total_tentatives'] ?? 0;
        $reussites = $evaluations['tentatives_reussies'] ?? 0;
        $echecs = $evaluations['tentatives_echouees'] ?? 0;
        $tauxReussite = $totalTentatives > 0 ? round(($reussites / $totalTentatives) * 100, 1) : 0;
        $difficultes = $pedagogicalData['difficultes_detectees'] ?? [];
        $maitrises = $pedagogicalData['maitrise_notions'] ?? [];
        $progression = $pedagogicalData['progression']['pourcentage_global'] ?? 0;

        // Détermination du niveau
        if ($totalTentatives === 0) {
            $performanceLevel = 'NON_EVALUABLE';
            $summary = "L'étudiant {$nom} n'a encore enregistré aucune tentative sur la plateforme. Une évaluation diagnostique préliminaire est requise.";
            $confidence = 0.3;
            $suggestedDifficulty = 'FACILE';
        } elseif ($tauxReussite >= 80 && $progression >= 60) {
            $performanceLevel = 'AVANCE';
            $summary = "{$nom} démontre une excellente assimilation globale des notions fondamentales avec un taux de réussite de {$tauxReussite}%. Le rythme d'acquisition est régulier et les erreurs sont isolées.";
            $confidence = 0.95;
            $suggestedDifficulty = 'DIFFICILE';
        } elseif ($tauxReussite >= 55) {
            $performanceLevel = 'MOYEN';
            $summary = "{$nom} présente des résultats honorables ({$tauxReussite}% de succès), mais des hésitations récurrentes sont perceptibles sur les concepts abstraits ou nécessitant des déductions complexes.";
            $confidence = 0.88;
            $suggestedDifficulty = 'MOYENNE';
        } else {
            $performanceLevel = 'EN_DIFFICULTE';
            $summary = "Alerte pédagogique pour {$nom} : taux d'échec élevé ({$echecs} échecs sur {$totalTentatives} tentatives). Des blocages méthodologiques et conceptuels nécessitent une remédiation ciblée.";
            $confidence = 0.92;
            $suggestedDifficulty = 'FACILE';
        }

        // Notions maîtrisées et en difficulté
        $mastered = [];
        $weak = [];
        foreach ($maitrises as $m) {
            $nomNotion = $m['nom_notion'] ?? 'Notion';
            if (($m['score_moyen'] ?? 0) >= 7.0 || ($m['niveau'] ?? '') === 'ACQUISE') {
                $mastered[] = $nomNotion;
            } else {
                $weak[] = $nomNotion;
            }
        }
        foreach ($difficultes as $d) {
            $desc = $d['notion'] ?? ($d['description'] ?? '');
            if ($desc && !in_array($desc, $weak, true)) {
                $weak[] = $desc;
            }
        }

        if (empty($mastered) && $tauxReussite > 50) {
            $mastered[] = "Notions fondamentales du Chapitre 1";
            $mastered[] = "Vocabulaire et syntaxe de base";
        }
        if (empty($weak) && $tauxReussite < 80) {
            $weak[] = "Application pratique sous contrainte de temps";
            $weak[] = "Structures algorithmiques conditionnelles";
        }

        $recurringErrors = [];
        if ($echecs > 0) {
            $recurringErrors[] = "Confusion entre clés publiques et privées ou protocoles symétriques";
            $recurringErrors[] = "Omission des conditions aux limites lors des calculs d'étapes";
        }

        $learningDifficulties = [];
        if (!empty($weak)) {
            $learningDifficulties[] = "Surcharge cognitive sur les énigmes à variables multiples";
            $learningDifficulties[] = "Difficulté à transférer un modèle théorique vers un cas d'application";
        }

        $recommendations = [
            "Proposer un parcours guidé avec décomposition pas-à-pas des défis complexes.",
            "Attribuer des indices gradués dès la 2ème minute sur les notions de niveau intermédiaire.",
            "Planifier un quiz court de renforcement avant le passage au défi suivant.",
        ];

        $chaptersToReview = [];
        if (!empty($weak)) {
            $chaptersToReview[] = "Introduction aux architectures et flux de données";
            $chaptersToReview[] = "Cryptographie et sécurisation des échanges";
        } else {
            $chaptersToReview[] = "Révisions générales de consolidation";
        }

        $dataLimitations = [];
        if ($totalTentatives < 5) {
            $dataLimitations[] = "Volume d'échantillonnage réduit (moins de 5 tentatives enregistrées).";
        }
        if (empty($difficultes)) {
            $dataLimitations[] = "Aucune difficulté déclarée manuellement dans le carnet d'apprentissage.";
        }

        return [
            'summary' => $summary,
            'performance_level' => $performanceLevel,
            'mastered_concepts' => array_values(array_unique($mastered)),
            'weak_concepts' => array_values(array_unique($weak)),
            'recurring_errors' => $recurringErrors,
            'learning_difficulties' => $learningDifficulties,
            'recommendations' => $recommendations,
            'chapters_to_review' => $chaptersToReview,
            'suggested_difficulty' => $suggestedDifficulty,
            'confidence' => $confidence,
            'data_limitations' => $dataLimitations,
            'generated_at' => now()->toIso8601String(),
            'provider' => 'mock',
            'model' => $this->model,
        ];
    }
}
