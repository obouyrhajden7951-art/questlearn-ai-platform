<?php

namespace App\Http\Resources\Etudiant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionEtoileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idTransaction' => $this->idTransaction,
            'idUtilisateur' => $this->idUtilisateur,
            'idTentative' => $this->idTentative,
            'nombre' => (int) $this->nombre,
            'typeTransaction' => $this->typeTransaction,
            'motif' => $this->motif,
            'dateTransaction' => $this->dateTransaction,
        ];
    }
}
