<?php

namespace App\Services\AI;

interface AIServiceInterface
{
    /**
     * Générer une réponse textuelle à partir d'un prompt système et d'une liste de messages.
     *
     * @param string $systemPrompt Contexte pédagogique ou consigne de personnalité
     * @param array<array{role: string, content: string}> $messages Historique de conversation
     * @param array{json?: bool} $options 'json' => true demande au fournisseur une réponse JSON pure
     * @return string
     *
     * @throws \App\Exceptions\AIProviderException
     */
    public function generateResponse(string $systemPrompt, array $messages, array $options = []): string;
}
