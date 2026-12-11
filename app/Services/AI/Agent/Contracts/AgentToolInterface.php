<?php

namespace App\Services\AI\Agent\Contracts;

use App\Services\AI\Agent\AgentRunContext;
use App\Services\AI\Agent\AgentToolException;

/**
 * Contrat d'un outil de l'Agent administrateur.
 *
 * Un outil est une capacité déclarative : le modèle propose son nom et ses
 * arguments, Laravel valide puis exécute. Aucune méthode de cet outil ne
 * doit être invoquée dynamiquement à partir d'une chaîne venant du modèle.
 */
interface AgentToolInterface
{
    /** Nom unique déclaré au modèle (format compatible fonction). */
    public function name(): string;

    /** Description destinée au modèle. */
    public function description(): string;

    /**
     * Schéma JSON des arguments (objet, additionalProperties=false).
     *
     * @return array<string, mixed>
     */
    public function parameters(): array;

    /**
     * Exécuter l'outil après validation des arguments et des permissions.
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>  Résultat structuré renvoyé au modèle
     *
     * @throws AgentToolException  En cas d'arguments invalides, de ressource
     *                             introuvable ou de refus d'autorisation.
     */
    public function execute(array $arguments, AgentRunContext $context): array;
}
