<?php

namespace App\Http\Resources\Etudiant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MonGroupeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idGroupe' => $this->idGroupe,
            'nomGroupe' => $this->nomGroupe,
            'descriptionGroupe' => $this->descriptionGroupe,
            'statutGroupe' => $this->statutGroupe,
            'dateCreationGroupe' => $this->dateCreationGroupe?->toISOString(),
            'cours' => $this->when($this->relationLoaded('cours') && $this->cours, fn () => [
                'idCours' => $this->cours->idCours,
                'titreCours' => $this->cours->titreCours,
                'descriptionCours' => $this->cours->descriptionCours,
            ]),
            'coursAssocies' => $this->when(
                $this->relationLoaded('coursAssocies'),
                fn () => $this->coursAssocies->map(fn ($c) => [
                    'idCours' => $c->idCours,
                    'titreCours' => $c->titreCours,
                    'statutCours' => $c->statutCours,
                    'dateAssociation' => $c->pivot?->dateAssociation,
                ])->values()
            ),
            'parcours' => $this->when($this->relationLoaded('parcours') && $this->parcours, fn () => [
                'idParcours' => $this->parcours->idParcours,
                'nomParcours' => $this->parcours->nomParcours,
                'descriptionParcours' => $this->parcours->descriptionParcours,
            ]),
            'membres' => $this->when(
                $this->relationLoaded('etudiantsActifs'),
                fn () => $this->etudiantsActifs->map(fn ($m) => [
                    'idUtilisateur' => $m->idUtilisateur,
                    'nomUtilisateur' => $m->nomUtilisateur,
                    'prenomUtilisateur' => $m->prenomUtilisateur,
                ])
            ),
        ];
    }
}
