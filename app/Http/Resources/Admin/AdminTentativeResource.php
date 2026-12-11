<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminTentativeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idTentative' => $this->idTentative,
            'idUtilisateur' => $this->idUtilisateur,
            'dateDebutTentative' => $this->dateDebutTentative,
            'dateFinTentative' => $this->dateFinTentative,
            'pointsTotal' => $this->when($this->isTerminee(), (float) $this->pointsTotal),
            'nbEssais' => (int) $this->nbEssais,
            'scoreTentative' => $this->when($this->isTerminee(), (float) $this->scoreTentative),
            'statutTentative' => $this->statutTentative,
            'etudiant' => $this->whenLoaded('utilisateur', fn () => [
                'idUtilisateur' => $this->utilisateur->idUtilisateur,
                'nomUtilisateur' => $this->utilisateur->nomUtilisateur,
                'prenomUtilisateur' => $this->utilisateur->prenomUtilisateur,
                'email' => $this->utilisateur->email,
            ]),
            'defi' => $this->whenLoaded('defi', fn () => [
                'idDefi' => $this->defi->idDefi,
                'titreDefi' => $this->defi->titreDefi,
                'typeDefi' => $this->defi->typeDefi,
                'scoreMinimum' => (float) $this->defi->scoreMinimum,
                'salle' => $this->defi->salle ? [
                    'idSalle' => $this->defi->salle->idSalle,
                    'nomSalle' => $this->defi->salle->nomSalle,
                ] : null,
            ]),
            'reponses' => $this->whenLoaded('reponses', fn () => $this->reponses->map(fn ($reponse) => [
                'idReponse' => $reponse->idReponse,
                'idQuestion' => $reponse->idQuestion,
                'question' => $reponse->question?->enonceQuestionDefi,
                'idOption' => $reponse->idOption,
                'option' => $reponse->option?->texteOptionReponse,
                'contenuReponseEtudiant' => $reponse->contenuReponseEtudiant,
                'numeroEssai' => (int) $reponse->numeroEssai,
                'estCorrecte' => (bool) $reponse->estCorrecteReponseEtudiant,
                'pointsObtenus' => (float) $reponse->pointsObtenus,
                'dateReponse' => $reponse->dateReponse,
            ])),
        ];
    }
}
