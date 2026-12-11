<?php

namespace App\Services;

use App\Models\Defi;
use App\Models\Indice;
use App\Models\Tentative;
use App\Models\Utilisateur;
use App\Models\UtilisationIndice;
use App\Exceptions\DefiNotAccessibleException;
use App\Exceptions\MaxIndicesReachedException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class HintService
{
    public function __construct(
        protected EtudiantDefiService $etudiantDefiService,
        protected StarService $starService
    ) {}

    /**
     * Obtenir la liste des indices associés à un défi accessible avec état de déblocage/consultation.
     * Le contenu textuel d'un indice n'est révélé QUE s'il a déjà été consulté.
     */
    public function getIndicesPourEtudiant(Utilisateur $etudiant, int $idDefi): array
    {
        $defi = Defi::with('salle')->find($idDefi);
        if (!$defi) {
            throw new NotFoundHttpException("Défi non trouvé.");
        }
        if (!$defi->isValide()) {
            throw new DefiNotAccessibleException("Les indices d'un défi non validé ne sont pas accessibles.");
        }
        $sallesAutorisees = $this->etudiantDefiService->getSallesAutoriseesIds($etudiant);
        if (!in_array($defi->idSalle, $sallesAutorisees, true)) {
            throw new DefiNotAccessibleException("Ce défi n'appartient pas au parcours de votre groupe actif.");
        }

        $indices = Indice::where('idDefi', $defi->idDefi)
            ->orderBy('ordreIndice', 'asc')
            ->get();

        // Récupérer les indices déjà consultés par cet étudiant pour ce défi
        $utilisations = UtilisationIndice::where('idUtilisateur', $etudiant->idUtilisateur)
            ->whereIn('idIndice', $indices->pluck('idIndice'))
            ->get()
            ->keyBy('idIndice');

        $nbUtilises = $utilisations->count();

        // Vérifier si 3 échecs ont été atteints sur ce défi (désactivation des indices)
        $nbEchecs = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('idDefi', $defi->idDefi)
            ->where('statutTentative', Tentative::STATUT_ECHOUEE)
            ->count();
        $indicesBloquesParEchecs = ($nbEchecs >= 3);

        $resultats = $indices->map(function ($indice) use ($utilisations) {
            $estConsulte = $utilisations->has($indice->idIndice);
            return [
                'idIndice' => $indice->idIndice,
                'idDefi' => $indice->idDefi,
                'ordreIndice' => $indice->ordreIndice,
                'estConsulte' => $estConsulte,
                'contenuIndice' => $estConsulte ? $indice->contenuIndice : null,
            ];
        });

        return [
            'totalIndicesDisponibles' => $indices->count(),
            'indicesUtilises' => $nbUtilises,
            'indicesRestants' => max(0, 3 - $nbUtilises),
            'bloqueApresTroisEchecs' => $indicesBloquesParEchecs,
            'indices' => $resultats,
        ];
    }

    /**
     * Utiliser / consulter un indice spécifique pour une tentative en cours.
     */
    public function utiliserIndice(Utilisateur $etudiant, int $idDefi, int $idIndice): UtilisationIndice
    {
        $defi = Defi::find($idDefi);
        if (!$defi) {
            throw new NotFoundHttpException("Défi non trouvé.");
        }
        if (!$defi->isValide()) {
            throw new DefiNotAccessibleException("Les indices d'un défi non validé ne sont pas accessibles.");
        }
        $indice = Indice::where('idIndice', $idIndice)
            ->where('idDefi', $defi->idDefi)
            ->first();

        if (!$indice) {
            throw new UnprocessableEntityHttpException("Cet indice n'appartient pas au défi indiqué.");
        }

        return DB::transaction(function () use ($etudiant, $defi, $indice): UtilisationIndice {
            $sallesAutorisees = $this->etudiantDefiService->getSallesAutoriseesIds($etudiant);
            if (!in_array((int) $defi->idSalle, $sallesAutorisees, true)) {
                throw new DefiNotAccessibleException("Ce défi ne fait pas partie d'une salle accessible de votre parcours actif.");
            }

            $tentative = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idDefi', $defi->idDefi)
                ->where('statutTentative', Tentative::STATUT_EN_COURS)
                ->lockForUpdate()
                ->first();
            if (!$tentative) {
                throw new UnprocessableEntityHttpException("Vous devez avoir une tentative en cours sur ce défi pour utiliser un indice.");
            }
            // Ordre des verrous identique à la clôture d'une tentative (tentative puis étudiant).
            // Le verrou utilisateur sérialise aussi les consultations sur plusieurs tentatives.
            Utilisateur::where('idUtilisateur', $etudiant->idUtilisateur)->lockForUpdate()->firstOrFail();

            $existant = UtilisationIndice::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idIndice', $indice->idIndice)
                ->where('idTentative', $tentative->idTentative)
                ->first();
            if ($existant) {
                return $existant->load('indice');
            }

            $nbEchecs = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idDefi', $defi->idDefi)
                ->where('statutTentative', Tentative::STATUT_ECHOUEE)
                ->count();
            if ($nbEchecs >= 3) {
                throw new UnprocessableEntityHttpException("Les demandes d'indices sont désactivées suite à 3 tentatives échouées sur ce défi. Une décision administrative est requise.");
            }

            $utilisations = UtilisationIndice::where('idUtilisateur', $etudiant->idUtilisateur)
                ->whereHas('indice', fn ($q) => $q->where('idDefi', $defi->idDefi))
                ->with('indice:idIndice,ordreIndice')
                ->get();
            $ordresDansTentative = $utilisations
                ->where('idTentative', $tentative->idTentative)
                ->pluck('indice.ordreIndice')
                ->filter()
                ->map(fn ($n) => (int) $n);
            $indicesDistincts = $utilisations->pluck('idIndice')->unique();
            if (!$indicesDistincts->contains($indice->idIndice) && $indicesDistincts->count() >= 3) {
                throw new MaxIndicesReachedException("Vous avez déjà consulté le nombre maximum autorisé de 3 indices pour ce défi.");
            }
            $prochainOrdre = $ordresDansTentative->isEmpty() ? 1 : $ordresDansTentative->max() + 1;
            if ((int) $indice->ordreIndice !== $prochainOrdre) {
                throw new UnprocessableEntityHttpException('Les indices doivent être consultés dans l’ordre 1, 2 puis 3.');
            }

            $this->starService->initialiserEtoiles($etudiant);
            $this->starService->debiterEtoiles($etudiant, 1, 'Perte de 1 étoile après consultation d’un indice', (int) $tentative->idTentative);
            return UtilisationIndice::create([
                'idUtilisateur' => $etudiant->idUtilisateur,
                'idIndice' => $indice->idIndice,
                'idTentative' => $tentative->idTentative,
                'dateUtilisation' => now(),
            ])->load('indice');
        }, 3);
    }
}
