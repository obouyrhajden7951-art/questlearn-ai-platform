<?php

namespace App\Services\AI\Agent;

use App\Services\AI\Agent\Contracts\AgentToolInterface;
use App\Services\AI\Agent\Tools\GetCourseStructureTool;
use App\Services\AI\Agent\Tools\ListExistingChallengesTool;
use App\Services\AI\Agent\Tools\SearchCourseContentTool;
use InvalidArgumentException;

/**
 * Registre allowlisté des outils de l'Agent.
 *
 * Seuls les outils enregistrés ici (instanciés par le code Laravel) peuvent
 * être proposés au modèle et exécutés : aucun nom venu du modèle n'est
 * jamais utilisé pour instancier une classe ou une méthode arbitraire.
 * Aucun outil de publication/validation n'y est enregistré.
 */
class AgentToolRegistry
{
    /** @var array<string, AgentToolInterface> */
    private array $tools = [];

    /**
     * @param  iterable<AgentToolInterface>  $tools
     */
    public function __construct(iterable $tools = [])
    {
        foreach ($tools as $tool) {
            $this->register($tool);
        }
    }

    /**
     * Registre par défaut du POC : structures, défis existants et recherche RAG (lecture seule).
     */
    public static function withDefaultTools(): self
    {
        return new self([
            app(GetCourseStructureTool::class),
            app(ListExistingChallengesTool::class),
            app(SearchCourseContentTool::class),
        ]);
    }

    public function register(AgentToolInterface $tool): void
    {
        $name = $tool->name();

        if (isset($this->tools[$name])) {
            throw new InvalidArgumentException("Outil d'agent déjà enregistré : {$name}.");
        }

        $this->tools[$name] = $tool;
    }

    public function get(string $name): ?AgentToolInterface
    {
        return $this->tools[$name] ?? null;
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->tools);
    }

    /**
     * Définitions au format attendu par l'endpoint compatible OpenAI.
     *
     * @return list<array{type: string, function: array{name: string, description: string, parameters: array}}>
     */
    public function definitions(): array
    {
        return array_map(fn (AgentToolInterface $tool): array => [
            'type' => 'function',
            'function' => [
                'name' => $tool->name(),
                'description' => $tool->description(),
                'parameters' => $tool->parameters(),
            ],
        ], array_values($this->tools));
    }
}
