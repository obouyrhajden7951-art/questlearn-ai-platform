<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\UtilisateurResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GroupeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idGroupe' => $this->idGroupe,
            'nomGroupe' => $this->nomGroupe,
            'descriptionGroupe' => $this->descriptionGroupe,
            'statutGroupe' => $this->statutGroupe,
            'dateCreationGroupe' => $this->dateCreationGroupe?->toISOString(),
            'dateArchivage' => $this->dateArchivage?->toISOString(),
            'cours' => $this->when($this->relationLoaded('cours') && $this->cours, fn () => [
                'idCours' => $this->cours->idCours,
                'titreCours' => $this->cours->titreCours,
                'statutCours' => $this->cours->statutCours,
            ]),
            'coursAssocies' => $this->when(
                $this->relationLoaded('coursAssocies'),
                fn () => $this->coursAssocies->map(fn ($c) => [
                    'idCours' => $c->idCours,
                    'titreCours' => $c->titreCours,
                    'statutCours' => $c->statutCours,
                    'estPrincipal' => (bool) ($c->pivot?->estPrincipal ?? ($c->idCours === $this->idCours)),
                    'dateAssociation' => $c->pivot?->dateAssociation,
                ])->values()
            ),
            'parcours' => $this->when($this->relationLoaded('parcours') && $this->parcours, fn () => [
                'idParcours' => $this->parcours->idParcours,
                'nomParcours' => $this->parcours->nomParcours,
                'statutParcours' => $this->parcours->statutParcours,
            ]),
            'nombreEtudiantsActifs' => $this->etudiants_actifs_count ?? ($this->relationLoaded('etudiantsActifs') ? $this->etudiantsActifs->count() : 0),
            'etudiantsActifs' => $this->when(
                $this->relationLoaded('etudiantsActifs'),
                fn () => UtilisateurResource::collection($this->etudiantsActifs)
            ),
            'historiqueAppartenances' => $this->when(
                $this->relationLoaded('appartenances'),
                fn () => AppartenanceResource::collection($this->appartenances)
            ),
        ];
    }
}
