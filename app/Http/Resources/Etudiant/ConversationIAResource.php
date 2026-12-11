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
            'idPersonnage' => $this->idPersonnage,
            'dateDebutConversationIA' => $this->dateDebutConversationIA,
            'dateFinConversationIA' => $this->dateFinConversationIA,
            // Relations chargées mais nulles selon le type (COMPAGNON_JEU sans chapitre,
            // CHATBOT_COURS sans personnage) : ne jamais déréférencer null.
            'chapitre' => $this->whenLoaded('chapitre', fn () => $this->chapitre ? [
                'idChapitre' => $this->chapitre->idChapitre,
                'titreChapitre' => $this->chapitre->titreChapitre,
            ] : null),
            'personnage' => $this->whenLoaded('personnage', fn () => $this->personnage ? [
                'idPersonnage' => $this->personnage->idPersonnage,
                'nomPersonnageIA' => $this->personnage->nomPersonnageIA,
                'typePersonnage' => $this->personnage->typePersonnage,
                'imageUrl' => $this->personnage->image_url,
            ] : null),
            'messages' => MessageIAResource::collection($this->whenLoaded('messages')),
        ];
    }
}
