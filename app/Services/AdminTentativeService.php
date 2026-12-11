<?php

namespace App\Services;

use App\Models\Tentative;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AdminTentativeService
{
    /**
     * Les résultats ne sont visibles que par l'administrateur créateur du cours
     * du groupe auquel l'étudiant appartenait à la date de la tentative.
     */
    public function getHistorique(Utilisateur $admin, array $filters = []): LengthAwarePaginator
    {
        $query = $this->scopeForAdmin($admin)
            ->with($this->relations());

        if (isset($filters['idUtilisateur'])) {
            $query->where('tentative.idUtilisateur', $filters['idUtilisateur']);
        }
        if (isset($filters['idGroupe'])) {
            $query->whereExists(function ($membership) use ($filters): void {
                $membership->selectRaw('1')
                    ->from('appartenance_groupe as ag_filter')
                    ->whereColumn('ag_filter.idUtilisateur', 'tentative.idUtilisateur')
                    ->where('ag_filter.idGroupe', $filters['idGroupe'])
                    ->whereColumn('ag_filter.dateDebutAppartenanceGroupe', '<=', 'tentative.dateDebutTentative')
                    ->where(function ($dates): void {
                        $dates->whereNull('ag_filter.dateFinAppartenanceGroupe')
                            ->orWhereColumn('ag_filter.dateFinAppartenanceGroupe', '>=', 'tentative.dateDebutTentative');
                    });
            });
        }
        if (isset($filters['idDefi'])) {
            $query->where('tentative.idDefi', $filters['idDefi']);
        }
        if (isset($filters['statutTentative'])) {
            $query->where('tentative.statutTentative', $filters['statutTentative']);
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);
        return $query->orderByDesc('tentative.idTentative')->paginate($perPage);
    }

    public function getDetails(Utilisateur $admin, int $idTentative): Tentative
    {
        $tentative = $this->scopeForAdmin($admin)
            ->with($this->relations())
            ->where('tentative.idTentative', $idTentative)
            ->first();

        if (!$tentative) {
            throw new NotFoundHttpException('Tentative non trouvée ou non autorisée.');
        }

        return $tentative;
    }

    private function scopeForAdmin(Utilisateur $admin): Builder
    {
        return Tentative::query()
            ->whereExists(function ($scope) use ($admin): void {
                $scope->selectRaw('1')
                    ->from('defi as d_scope')
                    ->join('etape_parcours as ep_scope', 'ep_scope.idSalle', '=', 'd_scope.idSalle')
                    ->join('parcours as p_scope', 'p_scope.idParcours', '=', 'ep_scope.idParcours')
                    ->join('groupe as g_scope', 'g_scope.idParcours', '=', 'p_scope.idParcours')
                    ->join('cours as c_scope', 'c_scope.idCours', '=', 'g_scope.idCours')
                    ->join('appartenance_groupe as ag_scope', 'ag_scope.idGroupe', '=', 'g_scope.idGroupe')
                    ->whereColumn('d_scope.idDefi', 'tentative.idDefi')
                    ->whereColumn('ag_scope.idUtilisateur', 'tentative.idUtilisateur')
                    ->whereColumn('p_scope.idCours', 'g_scope.idCours')
                    ->where('c_scope.idUtilisateurCreateur', $admin->idUtilisateur)
                    ->whereColumn('ag_scope.dateDebutAppartenanceGroupe', '<=', 'tentative.dateDebutTentative')
                    ->where(function ($dates): void {
                        $dates->whereNull('ag_scope.dateFinAppartenanceGroupe')
                            ->orWhereColumn('ag_scope.dateFinAppartenanceGroupe', '>=', 'tentative.dateDebutTentative');
                    });
            });
    }

    private function relations(): array
    {
        return [
            'utilisateur:idUtilisateur,nomUtilisateur,prenomUtilisateur,email',
            'defi:idDefi,titreDefi,typeDefi,scoreMinimum,idSalle',
            'defi.salle:idSalle,nomSalle',
            'reponses.question:idQuestion,enonceQuestionDefi,typeQuestionDefi',
            'reponses.option:idOption,idQuestion,texteOptionReponse,estCorrecteOptionReponse',
        ];
    }
}
