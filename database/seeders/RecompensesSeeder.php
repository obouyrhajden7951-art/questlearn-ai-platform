<?php

namespace Database\Seeders;

use App\Models\Badge;
use App\Models\CleJeu;
use App\Models\RegleXP;
use Illuminate\Database\Seeder;

/**
 * Données initiales idempotentes des récompenses (XP, badges, clés).
 * Aucun écrasement : firstOrCreate uniquement.
 */
class RecompensesSeeder extends Seeder
{
    public function run(): void
    {
        $reglesXP = [
            'DEFI_REUSSI' => ['nom' => 'Défi réussi', 'montant' => 100],
            'BONUS_PREMIERE_TENTATIVE' => ['nom' => 'Première réussite', 'montant' => 20],
            'BONUS_SANS_INDICE' => ['nom' => 'Réussite sans indice', 'montant' => 10],
            'SALLE_TERMINEE' => ['nom' => 'Salle terminée', 'montant' => 50],
            'PARCOURS_TERMINE' => ['nom' => 'Parcours terminé', 'montant' => 200],
        ];

        foreach ($reglesXP as $code => $regle) {
            RegleXP::firstOrCreate(
                ['codeRegleXP' => $code],
                ['nomRegleXP' => $regle['nom'], 'montantXP' => $regle['montant'], 'actif' => true]
            );
        }

        $badges = [
            'PREMIER_DEFI' => ['Premier défi', 'Réussir son premier défi.', 'DEFIS'],
            'PREMIERE_SALLE' => ['Première salle', 'Valider sa première salle de jeu.', 'ESCAPE_GAME'],
            'CINQ_DEFIS' => ['Cinq défis', 'Réussir cinq défis.', 'DEFIS'],
            'DIX_DEFIS' => ['Dix défis', 'Réussir dix défis.', 'DEFIS'],
            'SANS_INDICE' => ['Sans indice', 'Réussir un défi sans consulter d’indice.', 'MASTERY'],
            'PARCOURS_TERMINE' => ['Parcours terminé', 'Terminer toutes les étapes d’un parcours.', 'ESCAPE_GAME'],
            'PROGRESSION_REMARQUABLE' => ['Progression remarquable', 'Atteindre un score remarquable sur plusieurs défis.', 'MASTERY'],
        ];

        foreach ($badges as $code => [$nom, $description, $categorie]) {
            Badge::firstOrCreate(
                ['codeBadge' => $code],
                [
                    'nomBadge' => $nom,
                    'descriptionBadge' => $description,
                    'categorieBadge' => $categorie,
                    'actif' => true,
                ]
            );
        }

        CleJeu::firstOrCreate(
            ['codeCle' => 'CLE_PREMIERE_SALLE'],
            [
                'nomCle' => 'Clé de salle',
                'descriptionCle' => 'Clé obtenue à chaque salle de jeu validée.',
                'conditionType' => CleJeu::CONDITION_SALLE_VALIDEE,
                'actif' => true,
            ]
        );
    }
}
