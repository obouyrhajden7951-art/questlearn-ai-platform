<?php

namespace App\Services;

use App\Models\Parcours;
use App\Models\EtapeParcours;
use App\Models\SalleJeu;
use App\Exceptions\SalleAlreadyInParcoursException;
use App\Exceptions\EtapeOrderConflictException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class ParcoursService
{
    /**
     * Créer un nouveau parcours pour un cours.
     */
    public function createParcours(array $data): Parcours
    {
        return Parcours::create([
            'idCours' => $data['idCours'],
            'nomParcours' => $data['nomParcours'],
            'descriptionParcours' => $data['descriptionParcours'] ?? null,
            'statutParcours' => $data['statutParcours'] ?? Parcours::STATUT_BROUILLON,
        ]);
    }

    /**
     * Liste paginée ou filtrée des parcours.
     */
    public function getParcoursList(array $filters = []): LengthAwarePaginator
    {
        $query = Parcours::with(['cours:idCours,titreCours']);

        if (!empty($filters['idCours'])) {
            $query->where('idCours', $filters['idCours']);
        }

        if (!empty($filters['statutParcours'])) {
            $query->where('statutParcours', $filters['statutParcours']);
        }

        if (!empty($filters['recherche'])) {
            $searchTerm = '%' . $filters['recherche'] . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('nomParcours', 'like', $searchTerm)
                  ->orWhere('descriptionParcours', 'like', $searchTerm);
            });
        }

        $perPage = isset($filters['per_page']) ? (int) $filters['per_page'] : 15;
        return $query->orderBy('idParcours', 'desc')->paginate($perPage);
    }

    /**
     * Détails complets d'un parcours avec ses étapes ordonnées et salles.
     */
    public function getParcoursDetails(int $idParcours): Parcours
    {
        $parcours = Parcours::with([
            'cours',
            'etapes' => function ($q) {
                $q->orderBy('ordreEtapeParcours', 'asc')->with(['salle.chapitre']);
            }
        ])->find($idParcours);

        if (!$parcours) {
            throw new NotFoundHttpException("Parcours non trouvé avec l'identifiant {$idParcours}.");
        }

        return $parcours;
    }

    /**
     * Mettre à jour un parcours.
     */
    public function updateParcours(int $idParcours, array $data): Parcours
    {
        $parcours = Parcours::find($idParcours);
        if (!$parcours) {
            throw new NotFoundHttpException("Parcours non trouvé avec l'identifiant {$idParcours}.");
        }

        $parcours->update(array_filter([
            'nomParcours' => $data['nomParcours'] ?? null,
            'descriptionParcours' => array_key_exists('descriptionParcours', $data) ? $data['descriptionParcours'] : null,
            'statutParcours' => $data['statutParcours'] ?? null,
        ], fn($v) => !is_null($v)));

        return $parcours->fresh(['cours', 'etapes.salle']);
    }

    /**
     * Supprimer un parcours (si aucune dépendance bloquante).
     */
    public function deleteParcours(int $idParcours): void
    {
        $parcours = Parcours::find($idParcours);
        if (!$parcours) {
            throw new NotFoundHttpException("Parcours non trouvé.");
        }

        // Vérifier si des groupes utilisent ce parcours
        if ($parcours->groupes()->exists()) {
            throw new UnprocessableEntityHttpException("Impossible de supprimer ce parcours car des groupes y sont rattachés.");
        }

        DB::transaction(function () use ($parcours) {
            $parcours->etapes()->delete();
            $parcours->delete();
        });
    }

    /**
     * Ajouter une étape (salle de jeu) au parcours.
     */
    public function ajouterEtape(int $idParcours, int $idSalle, int $ordre): EtapeParcours
    {
        $parcours = Parcours::find($idParcours);
        if (!$parcours) {
            throw new NotFoundHttpException("Parcours non trouvé.");
        }

        $salle = SalleJeu::find($idSalle);
        if (!$salle) {
            throw new NotFoundHttpException("Salle de jeu non trouvée.");
        }

        // Vérifier si la salle est déjà dans le parcours
        $existsSalle = EtapeParcours::where('idParcours', $idParcours)
            ->where('idSalle', $idSalle)
            ->exists();
        if ($existsSalle) {
            throw new SalleAlreadyInParcoursException("La salle {$idSalle} est déjà présente dans ce parcours.");
        }

        // Vérifier si l'ordre est déjà pris
        $existsOrdre = EtapeParcours::where('idParcours', $idParcours)
            ->where('ordreEtapeParcours', $ordre)
            ->exists();
        if ($existsOrdre) {
            throw new EtapeOrderConflictException("L'ordre d'étape {$ordre} est déjà occupé dans ce parcours.");
        }

        return EtapeParcours::create([
            'idParcours' => $idParcours,
            'idSalle' => $idSalle,
            'ordreEtapeParcours' => $ordre,
        ])->load('salle.chapitre');
    }

    /**
     * Modifier l'ordre d'une étape ou permuter/décaler sans violer la contrainte d'unicité (idParcours, ordreEtapeParcours).
     */
    public function modifierOrdreEtape(int $idParcours, int $idEtape, int $nouvelOrdre): EtapeParcours
    {
        return DB::transaction(function () use ($idParcours, $idEtape, $nouvelOrdre) {
            $etape = EtapeParcours::where('idParcours', $idParcours)
                ->where('idEtape', $idEtape)
                ->lockForUpdate()
                ->first();

            if (!$etape) {
                throw new NotFoundHttpException("Étape de parcours non trouvée.");
            }

            $ancienOrdre = $etape->ordreEtapeParcours;
            if ($ancienOrdre === $nouvelOrdre) {
                return $etape->load('salle.chapitre');
            }

            // Récupérer toutes les étapes du parcours verrouillées
            $etapes = EtapeParcours::where('idParcours', $idParcours)
                ->lockForUpdate()
                ->orderBy('ordreEtapeParcours', 'asc')
                ->get();

            // Utiliser des ordres temporaires positifs : le SQL impose ordreEtapeParcours >= 1.
            $temporaryBase = max(
                (int) $etapes->max('ordreEtapeParcours'),
                $nouvelOrdre
            ) + $etapes->count() + 1;

            foreach ($etapes as $index => $item) {
                DB::table('etape_parcours')
                    ->where('idEtape', $item->idEtape)
                    ->update(['ordreEtapeParcours' => $temporaryBase + $index]);
            }

            // Calculer les nouveaux ordres
            foreach ($etapes as $item) {
                if ($item->idEtape === $idEtape) {
                    $orderToSet = $nouvelOrdre;
                } elseif ($ancienOrdre < $nouvelOrdre) {
                    // Déplacement vers le bas : les éléments entre ancienOrdre + 1 et nouvelOrdre remontent d'1 cran (-1)
                    if ($item->ordreEtapeParcours > $ancienOrdre && $item->ordreEtapeParcours <= $nouvelOrdre) {
                        $orderToSet = $item->ordreEtapeParcours - 1;
                    } else {
                        $orderToSet = $item->ordreEtapeParcours;
                    }
                } else {
                    // Déplacement vers le haut : les éléments entre nouvelOrdre et ancienOrdre - 1 descendent d'1 cran (+1)
                    if ($item->ordreEtapeParcours >= $nouvelOrdre && $item->ordreEtapeParcours < $ancienOrdre) {
                        $orderToSet = $item->ordreEtapeParcours + 1;
                    } else {
                        $orderToSet = $item->ordreEtapeParcours;
                    }
                }

                DB::table('etape_parcours')
                    ->where('idEtape', $item->idEtape)
                    ->update(['ordreEtapeParcours' => $orderToSet]);
            }

            return $etape->fresh(['salle.chapitre']);
        });
    }

    /**
     * Retirer une étape du parcours et réaligner les ordres restants de façon compacte.
     */
    public function retirerEtape(int $idParcours, int $idEtape): void
    {
        DB::transaction(function () use ($idParcours, $idEtape) {
            $etape = EtapeParcours::where('idParcours', $idParcours)
                ->where('idEtape', $idEtape)
                ->first();

            if (!$etape) {
                throw new NotFoundHttpException("Étape de parcours non trouvée.");
            }

            $deletedOrder = $etape->ordreEtapeParcours;
            $etape->delete();

            // Réordonner les étapes suivantes pour garder un ordre contigu
            $remaining = EtapeParcours::where('idParcours', $idParcours)
                ->where('ordreEtapeParcours', '>', $deletedOrder)
                ->orderBy('ordreEtapeParcours', 'asc')
                ->get();

            foreach ($remaining as $item) {
                $item->decrement('ordreEtapeParcours');
            }
        });
    }
}
