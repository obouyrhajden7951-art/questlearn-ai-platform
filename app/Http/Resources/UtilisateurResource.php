<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UtilisateurResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     * Explicitly prevents leaking motDePasse or internal hash.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'idUtilisateur' => $this->idUtilisateur,
            'nomUtilisateur' => $this->nomUtilisateur,
            'prenomUtilisateur' => $this->prenomUtilisateur,
            'email' => $this->email,
            'role' => $this->role,
        ];
    }
}
