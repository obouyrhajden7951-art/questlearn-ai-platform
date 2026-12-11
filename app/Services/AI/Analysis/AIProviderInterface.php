<?php

namespace App\Services\AI\Analysis;

interface AIProviderInterface
{
    /**
     * Exécuter une analyse pédagogique intelligente à partir d'un prompt système
     * et des données académiques de l'étudiant.
     *
     * @param string $systemPrompt Consigne et règles pédagogiques d'évaluation
     * @param array<string, mixed> $pedagogicalData Données factuelles de l'étudiant
     * @return array<string, mixed> Structure JSON validée retournée par l'IA
     *
     * @throws \App\Exceptions\AIProviderException
     */
    public function analyze(string $systemPrompt, array $pedagogicalData): array;

    /**
     * Vérifier si la clé API et la configuration minimale sont définies.
     */
    public function isConfigured(): bool;

    /**
     * Obtenir le nom lisible du fournisseur (gemini, openai, mock).
     */
    public function getProviderName(): string;

    /**
     * Obtenir le nom du modèle utilisé (ex: gemini-1.5-flash, gpt-4o-mini).
     */
    public function getModelName(): string;
}
