<?php

namespace App\Http\Resources\Etudiant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReponseEtudiantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tentative = $this->tentative;
        $isClosed = $tentative ? $tentative->isTerminee() : false;

        $data = [
            'idReponse' => $this->idReponse,
            'idTentative' => $this->idTentative,
            'idQuestion' => $this->idQuestion,
            'idOption' => $this->idOption,
            'contenuReponseEtudiant' => $this->contenuReponseEtudiant,
            'numeroEssai' => (int) $this->numeroEssai,
            'dateReponse' => $this->dateReponse,
        ];

        // Les points et le résultat ne sont dévoilés qu'une fois la tentative terminée
        if ($isClosed) {
            $data['pointsObtenus'] = (float) $this->pointsObtenus;
            $data['estCorrecteReponseEtudiant'] = (bool) $this->estCorrecteReponseEtudiant;
            $data['explicationReponse'] = $this->question?->explicationReponse;
        }

        return $data;
    }
}
