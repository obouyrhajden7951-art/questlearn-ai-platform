<?php

namespace App\Http\Resources\Etudiant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EtudiantDefiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idDefi' => $this->idDefi,
            'idSalle' => $this->idSalle,
            'titreDefi' => $this->titreDefi,
            'consigne' => $this->consigne,
            'typeDefi' => $this->typeDefi,
            'contenuConfiguration' => $this->safeConfiguration($this->contenuConfiguration),
            'scoreMinimum' => (float) $this->scoreMinimum,
            'salle' => $this->whenLoaded('salle', function () {
                return [
                    'idSalle' => $this->salle->idSalle,
                    'nomSalle' => $this->salle->nomSalle,
                    'typeSalle' => $this->salle->typeSalle,
                    'chapitre' => $this->salle->chapitre ? [
                        'idChapitre' => $this->salle->chapitre->idChapitre,
                        'titreChapitre' => $this->salle->chapitre->titreChapitre,
                    ] : null,
                ];
            }),
            'questions' => $this->whenLoaded('questions', function () {
                return $this->questions->map(function ($q) {
                    return [
                        'idQuestion' => $q->idQuestion,
                        'enonceQuestionDefi' => $q->enonceQuestionDefi,
                        'typeQuestionDefi' => $q->typeQuestionDefi,
                        'baremeQuestionDefi' => (float) $q->baremeQuestionDefi,
                        'ordreQuestionDefi' => $q->ordreQuestionDefi,
                        'options' => $q->options ? $q->options->map(function ($opt) {
                            return [
                                'idOption' => $opt->idOption,
                                'texteOptionReponse' => $opt->texteOptionReponse,
                                // Strictement masqué: estCorrecteOptionReponse
                            ];
                        }) : [],
                    ];
                });
            }),
            'indices' => $this->whenLoaded('indices', function () {
                return $this->indices->map(function ($ind) {
                    return [
                        'idIndice' => $ind->idIndice,
                        'contenuIndice' => $ind->contenuIndice,
                        'ordreIndice' => $ind->ordreIndice,
                    ];
                });
            }),
        ];
    }

    /** Remove answer and credential-like fields from the flexible JSON config. */
    private function safeConfiguration(mixed $configuration): mixed
    {
        if (! is_array($configuration)) {
            return null;
        }

        $safe = [];
        foreach ($configuration as $key => $value) {
            $normalizedKey = strtolower((string) preg_replace('/[^a-z0-9]/i', '', (string) $key));
            if (preg_match('/correct|answer|solution|reponseattendue|reponsecorrecte|bonnereponse|api.?key|secret|token|credential/', $normalizedKey)) {
                continue;
            }

            $safe[$key] = is_array($value) ? $this->safeConfiguration($value) : $value;
        }

        return $safe;
    }
}
