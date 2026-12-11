<?php

namespace App\Http\Resources\Exam;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentSoumissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $estPublie = $this->estPublie();

        return [
            'idSoumission'          => $this->idSoumission,
            'idExamen'              => $this->idExamen,
            'dateDebut'             => $this->dateDebut?->toIso8601String(),
            'dateSoumission'        => $this->dateSoumission?->toIso8601String(),
            'statutSoumission'      => $this->statutSoumission,
            'estPublie'             => $estPublie,
            // Strictement masqué tant que l'enseignant n'a pas validé et publié :
            'scoreTotal'            => $this->when($estPublie, (float) $this->scoreTotal),
            'commentaireEnseignant' => $this->when($estPublie, $this->commentaireEnseignant),
            'datePublication'       => $this->when($estPublie, $this->datePublication?->toIso8601String()),
            'examen'                => $this->whenLoaded('examen', fn () => [
                'idExamen'    => $this->examen->idExamen,
                'titreExamen' => $this->examen->titreExamen,
                'baremeTotal' => (float) $this->examen->baremeTotal,
            ]),
            'reponses'              => $this->when($estPublie && $this->relationLoaded('reponses'), function () {
                return $this->reponses->map(function ($r) {
                    return [
                        'idReponseExamen'       => $r->idReponseExamen,
                        'idQuestionExamen'      => $r->idQuestionExamen,
                        'texteReponse'          => $r->texteReponse,
                        'idOptionExamen'        => $r->idOptionExamen,
                        'scoreObtenu'           => (float) $r->scoreObtenu,
                        'commentaireEnseignant' => $r->commentaireEnseignant,
                        // Note : scoreProposeIA et justificationIA ne sont JAMAIS transmis à l'étudiant
                    ];
                });
            }),
        ];
    }
}
