<?php

namespace App\Services\Exam;

interface AIProviderInterface
{
    /**
     * Évaluer une réponse ouverte avec l'IA.
     *
     * @param string $enonce Énoncé de la question
     * @param string $reponse Réponse de l'étudiant
     * @param float $bareme Barème maximum pour cette question
     * @param string|null $criteres Critères d'évaluation ou indications pédagogiques
     * @param string|null $reponseAttendue Éléments de corrigé type
     * @return array{scorePropose: float, justification: string}
     */
    public function evaluerReponse(
        string $enonce,
        string $reponse,
        float $bareme,
        ?string $criteres = null,
        ?string $reponseAttendue = null
    ): array;
}
