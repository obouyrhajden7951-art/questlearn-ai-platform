<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IndiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idIndice' => $this->idIndice,
            'idDefi' => $this->idDefi,
            'contenuIndice' => $this->contenuIndice,
            'ordreIndice' => $this->ordreIndice,
        ];
    }
}
