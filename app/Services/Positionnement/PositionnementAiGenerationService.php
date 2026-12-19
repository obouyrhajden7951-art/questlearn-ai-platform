<?php

namespace App\Services\Positionnement;

use App\Services\AI\CloudflareAIClient;
use RuntimeException;

/**
 * Génération assistée (optionnelle) des questions d'un test de positionnement
 * via l'API Cloudflare Workers AI déjà utilisée par l'agent admin.
 * Passe par le service unique generateJSON (schéma validé + 1 retry).
 *
 * Le service retourne un BROUILLON de questions QCM normalisées : rien n'est
 * persisté. L'admin relit le brouillon puis l'ajoute au test via les endpoints
 * classiques de création de questions. La saisie manuelle reste possible.
 * Le contexte peut être enrichi par retrieve() (extraits RAG du cours).
 */
class PositionnementAiGenerationService
{
    public function __construct(
        private readonly CloudflareAIClient $cloudflare,
    ) {
    }

    /**
     * @return list<array{enonceQuestionTest: string, typeQuestionTest: string, options: list<array{texteOptionTest: string, estCorrecteOptionTest: bool}>}>
     *
     * @throws \App\Services\AI\CloudflareAIException configuration/réseau fournisseur
     * @throws RuntimeException                         réponse IA inexploitable
     */
    public function generateDraft(string $theme, int $nombreQuestions, ?string $contexte = null, ?string $ragContextText = null): array
    {
        $nombreQuestions = max(1, min(10, $nombreQuestions));

        $schema = [
            'type' => 'array',
            'minItems' => 1,
            'items' => [
                'type' => 'object',
                'required' => ['enonceQuestionTest', 'options'],
                'properties' => [
                    'enonceQuestionTest' => ['type' => 'string', 'minLength' => 3, 'maxLength' => 1000],
                    'options' => [
                        'type' => 'array',
                        'minItems' => 2,
                        'maxItems' => 6,
                        'items' => [
                            'type' => 'object',
                            'required' => ['texteOptionTest', 'estCorrecteOptionTest'],
                            'properties' => [
                                'texteOptionTest' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 500],
                                'estCorrecteOptionTest' => ['type' => 'boolean'],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $prompt = "Génère {$nombreQuestions} question(s) QCM de positionnement sur le thème : « {$theme} »."
            .($contexte !== null && trim($contexte) !== '' ? " Contexte du cours : {$contexte}." : '')
            ."\nLes questions doivent couvrir des notions fondamentales et progressives (facile à difficile) permettant d'estimer le niveau de l'étudiant (débutant, intermédiaire, avancé)."
            ."\nFormat JSON EXACT à respecter pour CHAQUE question et CHAQUE option (noms de champs obligatoires, ne pas renommer) : "
            .'{"enonceQuestionTest":"Énoncé ?","options":[{"texteOptionTest":"Bonne réponse","estCorrecteOptionTest":true},{"texteOptionTest":"Mauvaise réponse","estCorrecteOptionTest":false}]}';
        if ($ragContextText !== null && trim($ragContextText) !== '') {
            $prompt .= "\n\nExtraits des documents du cours (source prioritaire pour les questions) :\n{$ragContextText}";
        }

        $decoded = $this->cloudflare->generateJSON($prompt, $schema, [
            'system' => "Tu es un enseignant qui conçoit des tests de positionnement pour des étudiants. "
                ."Tu réponds UNIQUEMENT avec un tableau JSON valide, sans aucun texte autour. "
                ."Chaque question est un QCM avec exactement 4 options et exactement 1 bonne réponse (estCorrecteOptionTest=true). "
                ."Les énoncés et les options sont en français, clairs, sans ambiguïté, et les distracteurs sont plausibles.",
            'temperature' => 0.2,
            'max_completion_tokens' => 2048,
        ]);

        $questions = $this->normalizeQuestions($decoded, $nombreQuestions);

        if ($questions === []) {
            throw new RuntimeException(
                'La génération IA a renvoyé des questions inexploitables. '
                .'Réessayez avec un thème plus précis, ou créez les questions manuellement.'
            );
        }

        return $questions;
    }

    /**
     * Normalise le tableau décodé. Les questions invalides (énoncé vide,
     * moins de 2 options, zéro ou plusieurs bonnes réponses) sont écartées.
     *
     * @param  array<int, mixed>  $decoded
     * @return list<array{enonceQuestionTest: string, typeQuestionTest: string, options: list<array{texteOptionTest: string, estCorrecteOptionTest: bool}>}>
     */
    private function normalizeQuestions(array $decoded, int $maxQuestions): array
    {
        $questions = [];
        foreach ($decoded as $item) {
            if (! is_array($item)) {
                continue;
            }

            $enonce = trim((string) ($item['enonceQuestionTest'] ?? $item['enonce'] ?? ''));
            if ($enonce === '' || mb_strlen($enonce) > 1000 || ! is_array($item['options'] ?? null)) {
                continue;
            }

            $options = [];
            $correctCount = 0;
            foreach ($item['options'] as $option) {
                if (! is_array($option)) {
                    continue;
                }
                $texte = trim((string) ($option['texteOptionTest'] ?? $option['texte'] ?? ''));
                if ($texte === '' || mb_strlen($texte) > 500) {
                    continue;
                }
                $estCorrecte = (bool) ($option['estCorrecteOptionTest'] ?? $option['correct'] ?? false);
                $correctCount += $estCorrecte ? 1 : 0;
                $options[] = ['texteOptionTest' => $texte, 'estCorrecteOptionTest' => $estCorrecte];
            }

            if (count($options) < 2 || count($options) > 6 || $correctCount !== 1) {
                continue;
            }

            $questions[] = [
                'enonceQuestionTest' => $enonce,
                'typeQuestionTest' => 'QCM',
                'options' => $options,
            ];

            if (count($questions) >= $maxQuestions) {
                break;
            }
        }

        return $questions;
    }
}
