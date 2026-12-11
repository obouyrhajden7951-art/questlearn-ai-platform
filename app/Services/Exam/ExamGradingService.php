<?php

namespace App\Services\Exam;

use App\Models\ReponseExamen;
use App\Models\SoumissionExamen;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ExamGradingService
{
    /**
     * Permet à l'enseignant de réajuster les notes par question,
     * d'ajouter des commentaires pédagogiques et d'ajuster le score total.
     */
    public function modifierCorrection(
        SoumissionExamen $soumission,
        array $donnees,
        Utilisateur $enseignant
    ): SoumissionExamen {
        if ($soumission->estPublie()) {
            throw new InvalidArgumentException("Impossible de modifier une soumission dont la note a déjà été publiée.");
        }

        return DB::transaction(function () use ($soumission, $donnees): SoumissionExamen {
            if (! empty($donnees['reponses'])) {
                foreach ($donnees['reponses'] as $reponseData) {
                    $reponse = ReponseExamen::where('idSoumission', $soumission->idSoumission)
                        ->where('idReponseExamen', $reponseData['idReponseExamen'])
                        ->first();

                    if ($reponse) {
                        $reponse->update([
                            'scoreObtenu'           => round((float) $reponseData['scoreObtenu'], 2),
                            'commentaireEnseignant' => $reponseData['commentaireEnseignant'] ?? $reponse->commentaireEnseignant,
                            'statutCorrection'      => ReponseExamen::STATUT_VALIDEE,
                        ]);
                    }
                }
            }

            // Calcul du score total : soit explicite soit somme des réponses
            if (isset($donnees['scoreTotal'])) {
                $scoreTotal = round((float) $donnees['scoreTotal'], 2);
            } else {
                $scoreTotal = (float) $soumission->reponses()->sum('scoreObtenu');
            }

            $soumission->update([
                'scoreTotal'            => $scoreTotal,
                'commentaireEnseignant' => $donnees['commentaireEnseignant'] ?? $soumission->commentaireEnseignant,
                'statutSoumission'      => SoumissionExamen::STATUT_CORRIGE,
            ]);

            return $soumission->fresh(['reponses.question']);
        });
    }
}
