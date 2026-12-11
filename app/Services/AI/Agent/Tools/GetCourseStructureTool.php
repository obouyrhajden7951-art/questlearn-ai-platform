<?php

namespace App\Services\AI\Agent\Tools;

use App\Models\Cours;
use App\Models\SalleJeu;
use App\Services\AI\Agent\AgentRunContext;
use App\Services\AI\Agent\AgentToolException;
use App\Services\AI\Agent\Contracts\AgentToolInterface;

/**
 * Lecture de la structure d'un cours (chapitres, leçons, salles).
 * Aucun contenu pédagogique long n'est renvoyé au modèle.
 */
class GetCourseStructureTool implements AgentToolInterface
{
    public function name(): string
    {
        return 'get_course_structure';
    }

    public function description(): string
    {
        return 'Lire la structure d\'un cours QuestLearn : chapitres, leçons (titres et ordres uniquement) et salles de jeu associées. À utiliser pour analyser un cours avant toute proposition.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'cours_id' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'Identifiant du cours (idCours).',
                ],
            ],
            'required' => ['cours_id'],
            'additionalProperties' => false,
        ];
    }

    public function execute(array $arguments, AgentRunContext $context): array
    {
        $context->assertAdmin();

        $coursId = $arguments['cours_id'] ?? null;
        if (! is_int($coursId) || $coursId < 1) {
            throw new AgentToolException(
                'L\'argument cours_id est obligatoire et doit être un entier positif.',
                AgentToolException::CATEGORY_INVALID_ARGUMENTS,
                $this->name()
            );
        }

        $cours = Cours::query()->whereKey($coursId)
            ->with(['chapitres' => fn ($q) => $q->orderBy('ordreChapitre')
                ->with(['lecons' => fn ($lq) => $lq->orderBy('ordreLecon')->withCount('ressources')])])
            ->first();

        if ($cours === null) {
            throw new AgentToolException(
                'Cours introuvable.',
                AgentToolException::CATEGORY_NOT_FOUND,
                $this->name()
            );
        }

        $salles = SalleJeu::query()
            ->whereHas('chapitre', fn ($q) => $q->where('idCours', $coursId))
            ->orderBy('ordreSalleJeu')
            ->get(['idSalle', 'idChapitre', 'nomSalle', 'typeSalle', 'ordreSalleJeu']);

        return [
            'cours' => [
                'idCours' => $cours->idCours,
                'titreCours' => $cours->titreCours,
                'statutCours' => $cours->statutCours,
            ],
            'chapitres' => $cours->chapitres->map(fn ($chapitre): array => [
                'idChapitre' => $chapitre->idChapitre,
                'titreChapitre' => $chapitre->titreChapitre,
                'ordreChapitre' => $chapitre->ordreChapitre,
                'lecons' => $chapitre->lecons->map(fn ($lecon): array => [
                    'idLecon' => $lecon->idLecon,
                    'titreLecon' => $lecon->titreLecon,
                    'ordreLecon' => $lecon->ordreLecon,
                    'a_contenu' => is_string($lecon->contenuLecon) && trim($lecon->contenuLecon) !== '',
                    'nb_ressources' => (int) ($lecon->ressources_count ?? 0),
                ])->values()->all(),
            ])->values()->all(),
            'salles' => $salles->map(fn ($salle): array => [
                'idSalle' => $salle->idSalle,
                'idChapitre' => $salle->idChapitre,
                'nomSalle' => $salle->nomSalle,
                'typeSalle' => $salle->typeSalle,
                'ordreSalleJeu' => $salle->ordreSalleJeu,
            ])->values()->all(),
        ];
    }
}
