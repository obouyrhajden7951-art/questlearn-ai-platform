<?php

namespace App\Services\AI;

use App\Models\DifficulteEtudiant;
use App\Models\MaitriseNotion;
use App\Models\NotionPedagogique;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class DifficultyTrackingService
{
    /**
     * Enregistrer ou mettre à jour une difficulté observée chez un étudiant pour une notion donnée.
     */
    public function detecterOuMettreAJourDifficulte(
        Utilisateur $etudiant,
        int $idNotion,
        string $description,
        string $niveau = DifficulteEtudiant::NIVEAU_MOYEN
    ): DifficulteEtudiant {
        return DB::transaction(function () use ($etudiant, $idNotion, $description, $niveau) {
            $difficulte = DifficulteEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idNotion', $idNotion)
                ->first();

            if ($difficulte) {
                $difficulte->increment('nombreOccurrences');
                $difficulte->update([
                    'descriptionDifficulteEtudiant' => $description,
                    'niveauDifficulte' => $niveau,
                    'dateDerniereDetection' => now(),
                    'statutDifficulteEtudiant' => DifficulteEtudiant::STATUT_EN_COURS,
                ]);
                return $difficulte->fresh('notion');
            }

            return DifficulteEtudiant::create([
                'idUtilisateur' => $etudiant->idUtilisateur,
                'idNotion' => $idNotion,
                'descriptionDifficulteEtudiant' => $description,
                'niveauDifficulte' => $niveau,
                'nombreOccurrences' => 1,
                'datePremiereDetection' => now(),
                'dateDerniereDetection' => now(),
                'statutDifficulteEtudiant' => DifficulteEtudiant::STATUT_A_TRAITER,
            ])->load('notion');
        });
    }

    /**
     * Mettre à jour la maîtrise d'une notion pour un étudiant à partir d'un nouveau score obtenu.
     */
    public function updateMaitriseNotion(Utilisateur $etudiant, int $idNotion, float $scoreObtenu): MaitriseNotion
    {
        return DB::transaction(function () use ($etudiant, $idNotion, $scoreObtenu) {
            $maitrise = MaitriseNotion::where('idUtilisateur', $etudiant->idUtilisateur)
                ->where('idNotion', $idNotion)
                ->first();

            if ($maitrise) {
                // Nouveau score moyen (moyenne mobile simple avec le score précédent)
                $nouveauScore = round(($maitrise->scoreMoyen + $scoreObtenu) / 2, 2);
            } else {
                $nouveauScore = round($scoreObtenu, 2);
            }

            // Déterminer le niveau de maîtrise :
            // < 5.00 : NON_ACQUISE
            // 5.00 à 7.50 : EN_COURS
            // >= 7.50 : ACQUISE
            if ($nouveauScore < 5.00) {
                $niveau = MaitriseNotion::NIVEAU_NON_ACQUISE;
            } elseif ($nouveauScore < 7.50) {
                $niveau = MaitriseNotion::NIVEAU_EN_COURS;
            } else {
                $niveau = MaitriseNotion::NIVEAU_ACQUISE;
            }

            return MaitriseNotion::updateOrCreate(
                [
                    'idUtilisateur' => $etudiant->idUtilisateur,
                    'idNotion' => $idNotion,
                ],
                [
                    'niveauMaitrise' => $niveau,
                    'scoreMoyen' => $nouveauScore,
                    'dateMiseAJour' => now(),
                ]
            )->load('notion');
        });
    }

    /**
     * Obtenir la liste des difficultés d'un étudiant.
     */
    public function getDifficultesEtudiant(int $idEtudiant): Collection
    {
        return DifficulteEtudiant::where('idUtilisateur', $idEtudiant)
            ->with('notion')
            ->orderBy('dateDerniereDetection', 'desc')
            ->get();
    }

    /**
     * Obtenir le tableau de bord de maîtrise d'un étudiant.
     */
    public function getMaitrisesEtudiant(int $idEtudiant): Collection
    {
        return MaitriseNotion::where('idUtilisateur', $idEtudiant)
            ->with('notion')
            ->orderBy('scoreMoyen', 'desc')
            ->get();
    }
}
