<?php

namespace App\Services\AI;

interface AIServiceInterface
{
    /**
     * Générer une réponse textuelle à partir d'un prompt système et d'une liste de messages.
     *
     * @param string $systemPrompt Contexte pédagogique ou consigne de personnalité
     * @param array<array{role: string, content: string}> $messages Historique de conversation
     * @return string
     *
     * @throws \App\Exceptions\AIProviderException
     */
    public function generateResponse(string $systemPrompt, array $messages): string;
}
