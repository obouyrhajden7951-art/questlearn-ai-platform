<?php

namespace App\Services;

use App\Exceptions\SalleVerrouilleeException;
use App\Models\Defi;
use App\Models\EquipeDefi;
use App\Models\ResultatEquipe;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Collection;

/**
 * Gestion de l'ordre des défis d'une salle et du déblocage séquentiel
 * configurable (salle_jeu.deblocageSequentielDefis).
 */
class DefiOrdreService
{
    public const STATUT_REUSSI = 'REUSSI';
    public const STATUT_EN_COURS = 'EN_COURS';
    public const STATUT_DISPONIBLE = 'DISPONIBLE';
    public const STATUT_VERROUILLE = 'VERROUILLE';

    /** @return Collection<int, Defi> */
    public function defisOrdonnes(SalleJeu $salle, bool $seulementValides = true): Collection
    {
        return Defi::where('idSalle', $salle->idSalle)
            ->when($seulementValides, fn ($q) => $q->where('statutValidation', Defi::STATUT_VALIDE)->whereNull('dateRetrait'))
            ->orderBy('ordreDefi')
            ->orderBy('idDefi')
            ->get();
    }

    /** Un défi est réussi individuellement ou par son équipe (mode collaboratif). */
    public function estReussi(Utilisateur $etudiant, Defi $defi): bool
    {
        if (Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('idDefi', $defi->idDefi)
            ->where('statutTentative', Tentative::STATUT_REUSSIE)
            ->exists()) {
            return true;
        }

        if (! $defi->estCollaboratif) {
            return false;
        }

        $equipe = EquipeDefi::where('idDefi', $defi->idDefi)
            ->whereHas('membres', fn ($q) => $q->where('idUtilisateur', $etudiant->idUtilisateur))
            ->with('resultat')
            ->first();

        return $equipe?->resultat?->statutResultatEquipe === ResultatEquipe::STATUT_VALIDEE;
    }

    /**
     * Statut de chaque défi pour l'étudiant, dans l'ordre pédagogique.
     *
     * @return list<array{idDefi:int, titreDefi:string, ordreDefi:int, estObligatoire:bool, estCollaboratif:bool, statut:string, estProchain:bool}>
     */
    public function statutsPourEtudiant(Utilisateur $etudiant, SalleJeu $salle): array
    {
        $defis = $this->defisOrdonnes($salle);
        $precedentsObligatoiresReussis = true;
        $prochainTrouve = false;
        $rows = [];

        foreach ($defis as $defi) {
            $reussi = $this->estReussi($etudiant, $defi);
            $enCours = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idDefi', $defi->idDefi)
                ->where('statutTentative', Tentative::STATUT_EN_COURS)
                ->exists();

            $verrouille = (bool) $salle->deblocageSequentielDefis
                && ! $reussi
                && ! $precedentsObligatoiresReussis;

            $statut = $reussi
                ? self::STATUT_REUSSI
                : ($verrouille
                    ? self::STATUT_VERROUILLE
                    : ($enCours ? self::STATUT_EN_COURS : self::STATUT_DISPONIBLE));

            $estProchain = ! $prochainTrouve && ! $reussi && ! $verrouille;
            if ($estProchain) {
                $prochainTrouve = true;
            }

            $rows[] = [
                'idDefi' => (int) $defi->idDefi,
                'titreDefi' => (string) $defi->titreDefi,
                'ordreDefi' => (int) ($defi->ordreDefi ?? 1),
                'estObligatoire' => (bool) ($defi->estObligatoire ?? true),
                'estCollaboratif' => (bool) ($defi->estCollaboratif ?? false),
                'statut' => $statut,
                'estProchain' => $estProchain,
            ];

            if ($defi->estObligatoire && ! $reussi) {
                $precedentsObligatoiresReussis = false;
            }
        }

        return $rows;
    }

    /** Vérifie côté serveur que le défi est jouable (déblocage séquentiel éventuel). */
    public function assertDefiAccessible(Utilisateur $etudiant, Defi $defi): void
    {
        $salle = $defi->salle;
        if (! $salle || ! $salle->deblocageSequentielDefis) {
            return;
        }

        $row = collect($this->statutsPourEtudiant($etudiant, $salle))
            ->firstWhere('idDefi', (int) $defi->idDefi);

        if ($row && $row['statut'] === self::STATUT_VERROUILLE) {
            throw new SalleVerrouilleeException(
                "Ce défi est verrouillé : terminez d'abord les défis obligatoires précédents de la salle."
            );
        }
    }
}
