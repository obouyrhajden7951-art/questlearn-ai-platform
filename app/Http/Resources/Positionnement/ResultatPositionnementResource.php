<?php

namespace App\Http\Resources\Positionnement;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ResultatPositionnementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $baremeTotal = $this->test ? (float) $this->test->baremeTotal() : 0.0;
        $score = (float) $this->scoreResultatPositionnement;
        $pourcentage = $baremeTotal > 0 ? round(($score / $baremeTotal) * 100.0, 2) : 0.0;

        return [
            'idResultat' => $this->idResultat,
            'idUtilisateur' => $this->idUtilisateur,
            'idTest' => $this->idTest,
            'scoreResultatPositionnement' => $score,
            'baremeTotal' => $baremeTotal,
            'pourcentage' => $pourcentage,
            'niveauEstime' => $this->niveauEstime,
            'pointsFaibles' => is_array($this->pointsFaibles)
                ? $this->pointsFaibles
                : (is_string($this->pointsFaibles) && $this->pointsFaibles !== '' ? (json_decode($this->pointsFaibles, true) ?: []) : []),
            'statutValidation' => $this->statutValidation,
            'commentaireAdmin' => $this->commentaireAdmin,
            'dateValidationDiagnostic' => $this->dateValidationDiagnostic?->toIso8601String(),
            'validateur' => $this->whenLoaded('validateur', function () {
                return $this->validateur ? [
                    'idUtilisateur' => $this->validateur->idUtilisateur,
                    'nom' => $this->validateur->nomUtilisateur,
                    'prenom' => $this->validateur->prenomUtilisateur,
                    'email' => $this->validateur->email,
                ] : null;
            }),
            'datePassage' => $this->datePassage?->toIso8601String(),
            'utilisateur' => $this->whenLoaded('utilisateur', function () {
                return [
                    'idUtilisateur' => $this->utilisateur->idUtilisateur,
                    'nom' => $this->utilisateur->nom,
                    'prenom' => $this->utilisateur->prenom,
                    'email' => $this->utilisateur->email,
                ];
            }),
            'test' => new TestPositionnementResource($this->whenLoaded('test')),
            'reponses' => ReponseTestResource::collection($this->whenLoaded('reponses')),
        ];
    }
}
