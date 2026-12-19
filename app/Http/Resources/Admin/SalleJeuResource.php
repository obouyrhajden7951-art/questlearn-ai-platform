<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SalleJeuResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idSalle' => $this->idSalle,
            'idChapitre' => $this->idChapitre,
            'nomSalle' => $this->nomSalle,
            'descriptionSalleJeu' => $this->descriptionSalleJeu,
            'ordreSalleJeu' => $this->ordreSalleJeu,
            'typeSalle' => $this->typeSalle,
            'scoreMinimumSalle' => $this->scoreMinimumSalle,
            'nbActivitesObligatoires' => $this->nbActivitesObligatoires,
            'activitesIndispensablesJson' => $this->activitesIndispensablesJson ?? [],
            'deblocageSequentielDefis' => (bool) ($this->deblocageSequentielDefis ?? false),
            'cleRequiseCode' => $this->cleRequiseCode,
            'cheminImage3d' => $this->cheminImage3d,
            'image3dUrl' => $this->image3d_url,
            'cheminScene3d' => $this->cheminScene3d,
            'scene3dUrl' => $this->scene3d_url,
            'chapitre' => $this->whenLoaded('chapitre', function () {
                return [
                    'idChapitre' => $this->chapitre->idChapitre,
                    'titreChapitre' => $this->chapitre->titreChapitre,
                    'idCours' => $this->chapitre->idCours,
                ];
            }),
            // Types de défis réellement visibles par l'étudiant (validés et non retirés).
            'typesDefisActifs' => $this->whenLoaded('defis', fn () => $this->defis
                ->where('statutValidation', 'VALIDE')
                ->whereNull('dateRetrait')
                ->pluck('typeDefi')
                ->values()),
            // Liste minimale des défis pour configurer les activités indispensables côté admin.
            'defis' => $this->whenLoaded('defis', fn () => $this->defis->map(fn ($defi) => [
                'idDefi' => $defi->idDefi,
                'titreDefi' => $defi->titreDefi,
                'typeDefi' => $defi->typeDefi,
                'statutValidation' => $defi->statutValidation,
                'dateRetrait' => $defi->dateRetrait,
                'ordreDefi' => (int) ($defi->ordreDefi ?? 1),
                'estObligatoire' => (bool) ($defi->estObligatoire ?? true),
                'estCollaboratif' => (bool) ($defi->estCollaboratif ?? false),
                'tailleEquipeMax' => $defi->tailleEquipeMax,
            ])->values()),
        ];
    }
}
