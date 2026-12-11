<?php

namespace App\Http\Resources\Exam;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SoumissionExamenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idSoumission'           => $this->idSoumission,
            'idExamen'               => $this->idExamen,
            'idEtudiant'             => $this->idEtudiant,
            'dateDebut'              => $this->dateDebut?->toIso8601String(),
            'dateSoumission'         => $this->dateSoumission?->toIso8601String(),
            'statutSoumission'       => $this->statutSoumission,
            'scoreTotal'             => $this->scoreTotal !== null ? (float) $this->scoreTotal : null,
            'scoreProposeIA'         => $this->scoreProposeIA !== null ? (float) $this->scoreProposeIA : null,
            'commentaireEnseignant'  => $this->commentaireEnseignant,
            'idEnseignantValidateur' => $this->idEnseignantValidateur,
            'dateValidation'         => $this->dateValidation?->toIso8601String(),
            'datePublication'        => $this->datePublication?->toIso8601String(),
            'etudiant'               => $this->whenLoaded('etudiant', fn () => [
                'idUtilisateur'     => $this->etudiant->idUtilisateur,
                'nomUtilisateur'    => $this->etudiant->nomUtilisateur,
                'prenomUtilisateur' => $this->etudiant->prenomUtilisateur,
                'email'             => $this->etudiant->email,
            ]),
            'examen'                 => $this->whenLoaded('examen', fn () => [
                'idExamen'    => $this->examen->idExamen,
                'titreExamen' => $this->examen->titreExamen,
                'baremeTotal' => (float) $this->examen->baremeTotal,
            ]),
            'reponses'               => $this->whenLoaded('reponses', fn () => $this->reponses->map(function ($r) {
                return [
                    'idReponseExamen'       => $r->idReponseExamen,
                    'idQuestionExamen'      => $r->idQuestionExamen,
                    'question'              => $r->question ? [
                        'enonceQuestion'  => $r->question->enonceQuestion,
                        'typeQuestion'    => $r->question->typeQuestion,
                        'baremeQuestion'  => (float) $r->question->baremeQuestion,
                        'reponseAttendue' => $r->question->reponseAttendue,
                    ] : null,
                    'idOptionExamen'        => $r->idOptionExamen,
                    'texteReponse'          => $r->texteReponse,
                    'scoreObtenu'           => $r->scoreObtenu !== null ? (float) $r->scoreObtenu : null,
                    'scoreProposeIA'        => $r->scoreProposeIA !== null ? (float) $r->scoreProposeIA : null,
                    'justificationIA'       => $r->justificationIA,
                    'statutCorrection'      => $r->statutCorrection,
                    'commentaireEnseignant' => $r->commentaireEnseignant,
                ];
            })),
        ];
    }
}
