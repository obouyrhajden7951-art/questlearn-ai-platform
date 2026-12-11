<?php

namespace App\Services\AI\Agent\Tools;

use App\Models\Cours;
use App\Models\Defi;
use App\Services\AI\Agent\AgentRunContext;
use App\Services\AI\Agent\AgentToolException;
use App\Services\AI\Agent\Contracts\AgentToolInterface;

/**
 * Liste des défis existants d'un cours (lecture seule, aucun statut modifié).
 */
class ListExistingChallengesTool implements AgentToolInterface
{
    public function name(): string
    {
        return 'list_existing_challenges';
    }

    public function description(): string
    {
        return 'Lister les défis existants d\'un cours (titre, type, salle, chapitre, statut de validation, nombre de questions). À utiliser pour éviter les doublons avant toute proposition.';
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
                'statut_validation' => [
                    'type' => 'string',
                    'enum' => [Defi::STATUT_A_VALIDER, Defi::STATUT_VALIDE, Defi::STATUT_REFUSE],
                    'description' => 'Filtrer par statut de validation (optionnel).',
                ],
                'limite' => [
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 50,
                    'description' => 'Nombre maximal de défis retournés (défaut 20).',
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

        $statut = $arguments['statut_validation'] ?? null;
        if ($statut !== null && ! in_array($statut, Defi::STATUTS, true)) {
            throw new AgentToolException(
                'L\'argument statut_validation est invalide.',
                AgentToolException::CATEGORY_INVALID_ARGUMENTS,
                $this->name()
            );
        }

        $limite = $arguments['limite'] ?? 20;
        if (! is_int($limite) || $limite < 1 || $limite > 50) {
            throw new AgentToolException(
                'L\'argument limite doit être un entier entre 1 et 50.',
                AgentToolException::CATEGORY_INVALID_ARGUMENTS,
                $this->name()
            );
        }

        if (! Cours::query()->whereKey($coursId)->exists()) {
            throw new AgentToolException(
                'Cours introuvable.',
                AgentToolException::CATEGORY_NOT_FOUND,
                $this->name()
            );
        }

        $defis = Defi::query()
            ->whereHas('salle.chapitre', fn ($q) => $q->where('idCours', $coursId))
            ->when($statut !== null, fn ($q) => $q->where('statutValidation', $statut))
            ->with([
                'salle:idSalle,idChapitre,nomSalle',
                'salle.chapitre:idChapitre,titreChapitre',
            ])
            ->withCount('questions')
            ->orderByDesc('idDefi')
            ->limit($limite)
            ->get(['idDefi', 'idSalle', 'titreDefi', 'typeDefi', 'statutValidation']);

        return [
            'cours_id' => $coursId,
            'challenges' => $defis->map(fn (Defi $defi): array => [
                'idDefi' => $defi->idDefi,
                'titreDefi' => $defi->titreDefi,
                'typeDefi' => $defi->typeDefi,
                'statutValidation' => $defi->statutValidation,
                'idSalle' => $defi->idSalle,
                'nomSalle' => $defi->salle?->nomSalle,
                'idChapitre' => $defi->salle?->chapitre?->idChapitre,
                'titreChapitre' => $defi->salle?->chapitre?->titreChapitre,
                'nb_questions' => (int) ($defi->questions_count ?? 0),
            ])->values()->all(),
        ];
    }
}
