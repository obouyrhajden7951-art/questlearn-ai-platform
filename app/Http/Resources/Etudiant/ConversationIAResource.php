<?php

namespace App\Http\Resources\Etudiant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationIAResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idConversation' => $this->idConversation,
            'idUtilisateur' => $this->idUtilisateur,
            'typeConversation' => $this->typeConversation,
            'idChapitre' => $this->idChapitre,
            'idSalle' => $this->idSalle,
            'idPersonnage' => $this->idPersonnage,
            'dateDebutConversationIA' => $this->dateDebutConversationIA,
            'dateFinConversationIA' => $this->dateFinConversationIA,
            'chapitre' => $this->whenLoaded('chapitre', function () {
                return [
                    'idChapitre' => $this->chapitre->idChapitre,
                    'titreChapitre' => $this->chapitre->titreChapitre,
                ];
            }),
            'personnage' => $this->whenLoaded('personnage', function () {
                return [
                    'idPersonnage' => $this->personnage->idPersonnage,
                    'nomPersonnageIA' => $this->personnage->nomPersonnageIA,
                    'typePersonnage' => $this->personnage->typePersonnage,
                    'imageUrl' => $this->personnage->image_url,
                ];
            }),
            'messages' => MessageIAResource::collection($this->whenLoaded('messages')),
        ];
    }
}
