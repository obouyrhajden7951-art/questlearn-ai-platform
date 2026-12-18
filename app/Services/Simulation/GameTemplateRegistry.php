<?php

namespace App\Services\Simulation;

use App\Services\Simulation\Templates\{BinaryLabTemplate, CyberTypingTemplate, FormulaLabTemplate, GameTemplate, MatchConceptsTemplate};

/** Liste des types de jeux disponibles dans le Game Studio. Ajouter une ligne ici pour en proposer un nouveau. */
class GameTemplateRegistry
{
    /** @return array<string, GameTemplate> */
    public static function all(): array
    {
        $templates = [new MatchConceptsTemplate(), new CyberTypingTemplate(), new FormulaLabTemplate(), new BinaryLabTemplate()];

        return array_combine(array_map(fn (GameTemplate $t) => $t->id(), $templates), $templates);
    }

    public static function get(string $id): GameTemplate
    {
        return self::all()[$id] ?? throw new \InvalidArgumentException("Type de jeu inconnu : {$id}");
    }
}
