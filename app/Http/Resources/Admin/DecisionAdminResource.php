<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DecisionAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idDecision' => $this->idDecision,
            'idNotification' => $this->idNotification,
            'idUtilisateurAdmin' => $this->idUtilisateurAdmin,
            'idUtilisateurEtudiant' => $this->idUtilisateurEtudiant,
            'idSalle' => $this->idSalle,
            'typeDecision' => $this->typeDecision,
            'justification' => $this->justification,
            'dateDecision' => $this->dateDecision,
        ];
    }
}
