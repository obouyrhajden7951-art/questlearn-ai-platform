<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EtudiantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $currentMembership = $this->relationLoaded('appartenanceActive')
            ? $this->appartenanceActive
            : ($this->relationLoaded('appartenances')
                ? $this->appartenances->firstWhere('statutAppartenanceGroupe', 'ACTIF')
                : null);

        $currentGroupe = $currentMembership?->groupe;

        return [
            'idUtilisateur' => $this->idUtilisateur,
            'nomUtilisateur' => $this->nomUtilisateur,
            'prenomUtilisateur' => $this->prenomUtilisateur,
            'email' => $this->email,
            'telephone' => $this->telephone,
            'niveauEtude' => $this->niveauEtude,
            'etablissement' => $this->etablissement,
            'role' => $this->role,
            'statutUtilisateur' => (bool) $this->statutUtilisateur,
            'statutCompte' => $this->statutCompte ?? ($this->statutUtilisateur ? 'VALIDE' : 'SUSPENDU'),
            'motifDecision' => $this->motifDecision,
            'dateDecisionStatut' => $this->dateDecisionStatut?->toISOString(),
            'dateCreationUtilisateur' => $this->dateCreationUtilisateur?->toISOString(),
            'groupeActuel' => $currentGroupe ? [
                'idGroupe' => $currentGroupe->idGroupe,
                'nomGroupe' => $currentGroupe->nomGroupe,
                'statutGroupe' => $currentGroupe->statutGroupe,
                'dateDebut' => $currentMembership?->dateDebutAppartenanceGroupe?->toISOString(),
            ] : null,
            'historiqueAppartenances' => $this->when(
                $this->relationLoaded('appartenances'),
                fn () => AppartenanceResource::collection($this->appartenances)
            ),
            'decisionsCompte' => $this->when(
                $this->relationLoaded('decisionsCompte'),
                fn () => $this->decisionsCompte->map(fn ($d) => [
                    'idDecisionCompte' => $d->idDecisionCompte,
                    'ancienStatut' => $d->ancienStatut,
                    'nouveauStatut' => $d->nouveauStatut,
                    'motif' => $d->motif,
                    'dateDecision' => $d->dateDecision?->toISOString(),
                    'admin' => $d->relationLoaded('admin') && $d->admin ? [
                        'idUtilisateur' => $d->admin->idUtilisateur,
                        'nomComplet' => trim($d->admin->prenomUtilisateur.' '.$d->admin->nomUtilisateur),
                    ] : null,
                ])
            ),
        ];
    }
}
