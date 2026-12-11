<?php

namespace App\Http\Resources\Etudiant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageIAResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idMessage' => $this->idMessage,
            'idConversation' => $this->idConversation,
            'roleMessage' => $this->roleMessage,
            'contenuMessageIA' => $this->contenuMessageIA,
            'dateEnvoi' => $this->dateEnvoi,
        ];
    }
}
