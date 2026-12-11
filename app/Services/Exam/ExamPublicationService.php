<?php

namespace App\Services\Exam;

use App\Models\HistoriqueActivite;
use App\Models\SoumissionExamen;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ExamPublicationService
{
    /**
     * Valide formellement la correction par un enseignant/administrateur.
     */
    public function validerCorrection(
        SoumissionExamen $soumission,
        Utilisateur $enseignant
    ): SoumissionExamen {
        if ($soumission->estPublie()) {
            throw new InvalidArgumentException("Cette soumission est déjà validée et publiée.");
        }

        return DB::transaction(function () use ($soumission, $enseignant): SoumissionExamen {
            // S'assurer que chaque réponse a une note validée
            foreach ($soumission->reponses as $reponse) {
                if ($reponse->scoreObtenu === null) {
                    $reponse->update([
                        'scoreObtenu'      => $reponse->scoreProposeIA ?? 0.0,
                        'statutCorrection' => 'VALIDEE',
                    ]);
                }
            }

            // Calcul de la note totale si non définie
            $scoreTotal = $soumission->scoreTotal ?? (float) $soumission->reponses()->sum('scoreObtenu');

            $soumission->update([
                'scoreTotal'             => round($scoreTotal, 2),
                'idEnseignantValidateur' => $enseignant->idUtilisateur,
                'dateValidation'         => now(),
                'statutSoumission'       => SoumissionExamen::STATUT_VALIDE,
            ]);

            return $soumission->fresh(['reponses.question']);
        });
    }

    /**
     * Publie officiellement la note pour l'étudiant.
     * La note officielle devient consultable par l'étudiant après publication.
     * Interdiction absolue de publier si la correction n'a pas été formellement validée par un enseignant.
     */
    public function publierNote(
        SoumissionExamen $soumission,
        Utilisateur $enseignant
    ): SoumissionExamen {
        // Règle d'audit : validation humaine explicite obligatoire avant publication
        if (
            $soumission->statutSoumission !== SoumissionExamen::STATUT_VALIDE
            || $soumission->idEnseignantValidateur === null
            || $soumission->dateValidation === null
        ) {
            throw new InvalidArgumentException(
                "Impossible de publier la note : la correction doit d'abord faire l'objet d'une validation humaine explicite."
            );
        }

        return DB::transaction(function () use ($soumission, $enseignant): SoumissionExamen {
            $soumission->update([
                'statutSoumission' => SoumissionExamen::STATUT_PUBLIE,
                'datePublication'  => now(),
            ]);

            // Tracer dans l'historique d'activité si la table existe
            try {
                if (class_exists(HistoriqueActivite::class)) {
                    HistoriqueActivite::create([
                        'typeActivite'          => 'PUBLICATION_NOTE_EXAMEN',
                        'descriptionActivite'   => "Publication de la note officielle de l'examen #{$soumission->idExamen} pour l'étudiant #{$soumission->idEtudiant}",
                        'idEtudiant'            => $soumission->idEtudiant,
                        'idAdministrateur'      => $enseignant->idUtilisateur,
                        'donneesComplementaires'=> [
                            'idExamen'     => $soumission->idExamen,
                            'idSoumission' => $soumission->idSoumission,
                            'scoreTotal'   => $soumission->scoreTotal,
                        ],
                    ]);
                }
            } catch (\Throwable) {
                // Silencieux si historique non initialisé
            }

            return $soumission->fresh(['reponses.question']);
        });
    }
}
