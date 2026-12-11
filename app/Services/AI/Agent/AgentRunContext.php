<?php

namespace App\Services\AI\Agent;

use App\Models\Utilisateur;
use Illuminate\Support\Str;

/**
 * Contexte d'exécution d'un run de l'Agent administrateur.
 *
 * L'administrateur et le cours éventuellement ciblé sont déterminés côté
 * Laravel (session authentifiée / demande validée), jamais par le modèle.
 */
class AgentRunContext
{
    public readonly string $runId;

    public readonly float $startedAt;

    public function __construct(
        public readonly Utilisateur $admin,
        public readonly ?int $coursId = null,
    ) {
        $this->runId = (string) Str::uuid();
        $this->startedAt = microtime(true);
    }

    public static function create(Utilisateur $admin, ?int $coursId = null): self
    {
        return new self($admin, $coursId);
    }

    /**
     * Seul un administrateur actif peut piloter l'Agent.
     *
     * @throws AgentToolException
     */
    public function assertAdmin(): void
    {
        if ($this->admin->role !== Utilisateur::ROLE_ADMIN || ! $this->admin->isActive()) {
            throw new AgentToolException(
                'Seul un administrateur actif peut utiliser l\'agent IA.',
                AgentToolException::CATEGORY_FORBIDDEN
            );
        }
    }

    public function elapsedSeconds(): float
    {
        return microtime(true) - $this->startedAt;
    }
}
