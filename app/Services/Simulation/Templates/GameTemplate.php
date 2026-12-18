<?php

namespace App\Services\Simulation\Templates;

/**
 * Un type de jeu du Game Studio. Pour en ajouter un :
 *  1. créer une classe qui implémente cette interface,
 *  2. l'inscrire dans GameTemplateRegistry,
 *  3. créer le composant React correspondant (frontend/src/features/simulation-studio/templates).
 * L'IA ne fait que remplir la configuration ; la correction est faite ici, côté serveur.
 */
interface GameTemplate
{
    public function id(): string;

    public function label(): string;

    public function description(): string;

    /** Vrai si l'admin peut saisir le contenu à la main (éditeur dans le Game Studio). */
    public function manual(): bool;

    /** Consigne donnée à l'IA : clés JSON supplémentaires attendues pour ce jeu. */
    public function promptSpec(): string;

    /** @return array{0: array, 1: string[], 2: string[]} configuration, erreurs bloquantes, avertissements */
    public function validatePlan(array $plan, string $source): array;

    /** Configuration envoyée à l'étudiant, sans les réponses. */
    public function studentView(array $config): array;

    /** Règles de validation Laravel pour les réponses de l'étudiant. */
    public function answerRules(array $config): array;

    /** @return array{0: int, 1: int, 2: bool[]} bonnes réponses, total, et réussite de chaque élément (sans révéler la solution) */
    public function grade(array $config, array $answers): array;
}
