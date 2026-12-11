<?php

namespace App\Services\Exam;

use App\Exceptions\AIProviderException;
use App\Services\AI\AIProviderService as BaseAIProviderService;
use Illuminate\Support\Facades\Log;

class AIProviderService implements AIProviderInterface
{
    public function __construct(
        protected BaseAIProviderService $baseAIProvider
    ) {}

    public function evaluerReponse(
        string $enonce,
        string $reponse,
        float $bareme,
        ?string $criteres = null,
        ?string $reponseAttendue = null
    ): array {
        // Mode dégradé si la réponse est vide
        if (trim($reponse) === '') {
            return [
                'scorePropose'  => 0.0,
                'justification' => 'Aucune réponse fournie par l\'étudiant.',
            ];
        }

        // Si l'IA n'est pas configurée dans .env, mode dégradé gracieux (sans planter l'application)
        if (! $this->baseAIProvider->isConfigured()) {
            return [
                'scorePropose'  => 0.0,
                'justification' => 'Fournisseur IA non configuré (mode manuel requis par l\'enseignant).',
            ];
        }

        $systemPrompt = <<<PROMPT
Tu es un enseignant et examinateur expert. Ton rôle est d'évaluer la réponse d'un étudiant à une question d'examen final.
Tu dois renvoyer STRICTEMENT un objet JSON valide, sans texte d'introduction ni balises markdown (pas de ```json), au format suivant :
{
  "scorePropose": 3.5,
  "justification": "Explication pédagogique claire et concise de l'évaluation."
}
Règles :
1. "scorePropose" doit être un nombre décimal compris entre 0 et {$bareme}.
2. "justification" doit expliquer les points forts, manques ou erreurs constatés.
PROMPT;

        $userPrompt = "QUESTION : {$enonce}\n";
        $userPrompt .= "BARÈME MAXIMUM : {$bareme} points\n";
        if ($criteres) {
            $userPrompt .= "CRITÈRES D'ÉVALUATION : {$criteres}\n";
        }
        if ($reponseAttendue) {
            $userPrompt .= "RÉPONSE ATTENDUE / CORRIGÉ TYPE : {$reponseAttendue}\n";
        }
        $userPrompt .= "RÉPONSE DE L'ÉTUDIANT : \n\"{$reponse}\"\n";
        $userPrompt .= "Fournis ton évaluation JSON :";

        try {
            $rawResponse = $this->baseAIProvider->generateResponse($systemPrompt, [
                ['role' => 'user', 'content' => $userPrompt],
            ]);

            // Nettoyage de la réponse pour extraire le JSON
            $cleanJson = trim($rawResponse);
            $cleanJson = preg_replace('/^```(?:json)?/i', '', $cleanJson);
            $cleanJson = preg_replace('/```$/', '', $cleanJson);
            $cleanJson = trim($cleanJson);

            $data = json_decode($cleanJson, true);

            if (! is_array($data) || ! isset($data['scorePropose'])) {
                Log::warning("Échec du décodage de la réponse IA pour examen: {$rawResponse}");
                return [
                    'scorePropose'  => 0.0,
                    'justification' => 'Proposition IA non exploitable (format invalide). Relecture manuelle requise.',
                ];
            }

            $score = (float) $data['scorePropose'];
            // Borner le score entre 0 et le barème
            $scoreClamped = max(0.0, min((float) $bareme, round($score, 2)));

            return [
                'scorePropose'  => $scoreClamped,
                'justification' => (string) ($data['justification'] ?? 'Évaluation basée sur les critères fournis.'),
            ];
        } catch (AIProviderException $e) {
            Log::warning("Erreur AIProviderException lors de l'examen: " . $e->getMessage());
            return [
                'scorePropose'  => 0.0,
                'justification' => 'Fournisseur IA momentanément indisponible. Correction manuelle nécessaire.',
            ];
        } catch (\Throwable $e) {
            Log::error("Erreur inattendue IA examen: " . $e->getMessage());
            return [
                'scorePropose'  => 0.0,
                'justification' => 'Erreur technique lors de la proposition IA. Correction manuelle nécessaire.',
            ];
        }
    }
}
