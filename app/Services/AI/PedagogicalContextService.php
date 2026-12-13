<?php

namespace App\Services\AI;

use App\Models\Chapitre;
use App\Models\Defi;
use App\Models\PersonnageIA;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use App\Models\DifficulteEtudiant;

class PedagogicalContextService
{
    /**
     * Construire le contexte système pour le chatbot de cours.
     */
    public function buildCourseChatContext(?int $idChapitre): string
    {
        $context = "Tu es le tuteur pédagogique intelligent de la plateforme d'apprentissage QuestLearn AI.\n";
        $context .= "Ton rôle est d'expliquer les notions avec clarté, pédagogie et bienveillance, en donnant des exemples concrets et simples.\n";
        $context .= "RÈGLES IMPORTANTES :\n";
        $context .= "1. Base tes explications en priorité sur le contenu du cours et du chapitre indiqué ci-dessous.\n";
        $context .= "2. N'invente pas des éléments en prétendant qu'ils proviennent du cours.\n";
        $context .= "3. Si une information n'est pas couverte par le cours, indique-le clairement à l'étudiant.\n\n";

        if ($idChapitre) {
            $chapitre = Chapitre::with(['cours', 'lecons', 'objectifsPedagogiques'])->find($idChapitre);
            if ($chapitre) {
                $context .= "--- CONTEXTE PÉDAGOGIQUE DU COURS ---\n";
                $context .= "Cours : " . ($chapitre->cours ? $chapitre->cours->titreCours : 'Non spécifié') . "\n";
                $context .= "Chapitre actuel : {$chapitre->titreChapitre}\n";
                if ($chapitre->descriptionChapitre) {
                    $context .= "Description : {$chapitre->descriptionChapitre}\n";
                }

                if ($chapitre->objectifsPedagogiques->isNotEmpty()) {
                    $context .= "Objectifs pédagogiques :\n";
                    foreach ($chapitre->objectifsPedagogiques as $obj) {
                        $context .= "- {$obj->libelle}\n";
                    }
                }

                if ($chapitre->lecons->isNotEmpty()) {
                    $context .= "Leçons du chapitre :\n";
                    foreach ($chapitre->lecons as $lecon) {
                        $context .= "* {$lecon->titreLecon} : " . mb_substr(strip_tags($lecon->contenuLecon ?? ''), 0, 300) . "...\n";
                    }
                }
                $context .= "--------------------------------------\n";
            }
        }

        return $context;
    }

    /**
     * Construire le prompt système pour le compagnon IA de jeu.
     */
    public function buildCompanionContext(Utilisateur $etudiant, PersonnageIA $personnage, ?int $idSalle = null): string
    {
        $genre = $personnage->typePersonnage === PersonnageIA::TYPE_FEMININ ? 'femme' : 'homme';

        $prompt = "Tu es {$personnage->nomPersonnageIA}, le fidèle compagnon IA ({$genre}) de l'étudiant {$etudiant->prenomUtilisateur} dans le jeu QuestLearn AI.\n";
        $prompt .= "Personnalité : Pédagogique, encourageant, dynamique, bienveillant et immersif.\n";
        $prompt .= "Description de ton avatar : {$personnage->descriptionPersonnageIA}\n\n";
        $prompt .= "RÈGLES D'OR DU COMPAGNON :\n";
        $prompt .= "- Accueille l'étudiant, soutiens-le dans ses défis et motive-le face à l'échec.\n";
        $prompt .= "- NE DONNE JAMAIS DIRECTEMENT LA SOLUTION FINALE d'un défi ou d'une question avant que l'étudiant ait réfléchi. Donne plutôt des indices gradués, des pistes de réflexion ou des rappels de cours.\n";
        $prompt .= "- Fais des phrases concises, captivantes et adaptées au ton d'un jeu vidéo éducatif.\n\n";

        // Contexte de la salle et du défi actuel
        if ($idSalle) {
            $salle = SalleJeu::with(['chapitre.cours', 'defis'])->find($idSalle);
            if ($salle) {
                $prompt .= "--- MISSION ACTUELLE DU JOUEUR ---\n";
                $prompt .= "Salle : {$salle->nomSalle} (Niveau {$salle->ordreSalleJeu})\n";
                foreach ($salle->defis->where('statutValidation', 'VALIDE') as $defi) {
                    $prompt .= "Défi : {$defi->titreDefi}\n";
                    $prompt .= "Consigne de mission : {$defi->consigne}\n";
                }
                $prompt .= "-----------------------------------\n";
            }
        }

        // Difficultés déjà répertoriées pour cet étudiant
        $difficultes = DifficulteEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
            ->whereIn('statutDifficulteEtudiant', ['A_TRAITER', 'EN_COURS'])
            ->with('notion')
            ->limit(3)
            ->get();

        if ($difficultes->isNotEmpty()) {
            $prompt .= "Points d'attention particuliers chez cet étudiant :\n";
            foreach ($difficultes as $diff) {
                $nomNotion = $diff->notion ? $diff->notion->nomNotion : 'Notion';
                $prompt .= "- A des difficultés avec '{$nomNotion}' ({$diff->descriptionDifficulteEtudiant})\n";
            }
        }

        return $prompt;
    }
}
