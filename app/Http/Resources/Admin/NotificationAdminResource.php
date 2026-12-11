<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idNotification' => $this->idNotification,
            'idUtilisateurEtudiant' => $this->idUtilisateurEtudiant,
            'idDefi' => $this->idDefi,
            'idUtilisateurAdminDestinataire' => $this->idUtilisateurAdminDestinataire,
            'message' => $this->message,
            'dateCreationNotificationAdmin' => $this->dateCreationNotificationAdmin,
            'statutNotificationAdmin' => $this->statutNotificationAdmin,
            'etudiant' => $this->whenLoaded('etudiant', function () {
                return [
                    'idUtilisateur' => $this->etudiant->idUtilisateur,
                    'nomComplet' => "{$this->etudiant->prenomUtilisateur} {$this->etudiant->nomUtilisateur}",
                    'email' => $this->etudiant->email,
                ];
            }),
            'defi' => $this->whenLoaded('defi', function () {
                return [
                    'idDefi' => $this->defi->idDefi,
                    'titreDefi' => $this->defi->titreDefi,
                    'idSalle' => $this->defi->idSalle,
                ];
            }),
            'decision' => $this->whenLoaded('decision', function () {
                return [
                    'idDecision' => $this->decision->idDecision,
                    'typeDecision' => $this->decision->typeDecision,
                    'justification' => $this->decision->justification,
                    'dateDecision' => $this->decision->dateDecision,
                ];
            }),
        ];
    }
}
