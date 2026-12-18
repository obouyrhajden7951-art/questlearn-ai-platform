<?php

namespace App\Http\Resources\Etudiant;

use App\Models\Ressource;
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
            $data['notionLiee'] = $this->question?->notionLiee;

            // Feedback de remédiation : notion en erreur + ressource de révision.
            if (! $this->estCorrecteReponseEtudiant) {
                $notion = $this->question?->notionLiee;
                $data['conseilRevision'] = $notion
                    ? "Révise la notion « {$notion} » puis retente ce défi."
                    : 'Relis la consigne et les ressources du chapitre avant de retenter.';

                $criteres = is_array($this->question?->criteresCorrection) ? $this->question->criteresCorrection : [];
                $idRessource = isset($criteres['idRessourceRevision']) ? (int) $criteres['idRessourceRevision'] : null;
                $idChapitre = $this->question?->defi?->salle?->idChapitre;

                $ressource = $idRessource
                    ? Ressource::find($idRessource)
                    : ($idChapitre ? Ressource::where('idChapitre', $idChapitre)->orderBy('idRessource')->first() : null);

                if ($ressource) {
                    $data['ressourceRevision'] = [
                        'idRessource' => $ressource->idRessource,
                        'titreRessource' => $ressource->titreRessource,
                        'typeRessource' => $ressource->typeRessource,
                    ];
                }
            }
        }

        return $data;
    }
}
