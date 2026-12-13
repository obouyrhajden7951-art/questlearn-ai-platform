<?php

namespace App\Services\Simulation;

use App\Services\AI\{AIProviderService, AIServiceInterface, CloudflareAIClient};

/** Demande un texte à l'IA : Gemini/OpenAI si une clé AI_API_KEY existe, sinon Cloudflare (déjà configuré pour l'agent admin). */
class AiText
{
    public static function ask(AIServiceInterface $ai, string $system, string $user): string
    {
        $geminiOuOpenai = in_array(config('services.ai.provider'), ['gemini', 'openai'], true)
            && trim((string) config('services.ai.api_key')) !== '';
        $cloudflare = new CloudflareAIClient();

        if ($ai instanceof AIProviderService && ! $geminiOuOpenai && $cloudflare->isConfigured()) {
            $res = $cloudflare->chat(
                [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $user]],
                ['temperature' => 0.2, 'max_completion_tokens' => 3000],
            );

            return (string) ($res['content'] ?? '');
        }

        return $ai->generateResponse($system, [['role' => 'user', 'content' => $user]]);
    }
}
