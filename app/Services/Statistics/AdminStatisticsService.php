<?php

namespace App\Services\Statistics;

use Illuminate\Support\Facades\DB;

/**
 * Service des statistiques administrateur (Phase 10).
 * Toutes les requêtes sont des agrégations SQL — rien n'est chargé en mémoire en totalité.
 */
class AdminStatisticsService
{
    // -------------------------------------------------------------------------
    // A. Statistiques globales de la plateforme
    // -------------------------------------------------------------------------

    public function statistiquesGlobales(): array
    {
        $etudiants = DB::table('utilisateur')
            ->where('role', 'ETUDIANT')
            ->where('statutUtilisateur', 1)
            ->count();

        $groupes = DB::table('groupe')->count();

        $coursPub = DB::table('cours')->where('statutCours', 'PUBLIE')->count();

        $defisValides = DB::table('defi')->where('statutValidation', 'VALIDE')->count();

        $totalTentatives = DB::table('tentative')->count();

        // Score moyen global sur les tentatives terminées (2 décimales)
        $scoreMoyenGlobal = DB::table('tentative')
            ->whereIn('statutTentative', ['REUSSIE', 'ECHOUEE'])
            ->avg('scoreTentative');

        $defisReussis = DB::table('tentative')->where('statutTentative', 'REUSSIE')->count();

        $defisEchoues = DB::table('tentative')->where('statutTentative', 'ECHOUEE')->count();

        $conversations = DB::table('conversation_ia')->count();

        $notifEnAttente = DB::table('notification_admin')
            ->where('statutNotificationAdmin', 'NON_LUE')
            ->count();

        $demandesInscription = DB::table('utilisateur')
            ->where('role', 'ETUDIANT')
            ->where('statutCompte', 'EN_ATTENTE')
            ->count();

        $defisAValider = DB::table('defi')
            ->where('statutValidation', 'A_VALIDER')
            ->count();

        return [
            'etudiants_actifs' => $etudiants,
            'groupes' => $groupes,
            'cours_publies' => $coursPub,
            'defis_valides' => $defisValides,
            'defis_a_valider' => $defisAValider,
            'demandes_inscription_attente' => $demandesInscription,
            'tentatives_total' => $totalTentatives,
            'defis_reussis' => $defisReussis,
            'defis_echoues' => $defisEchoues,
            'taux_reussite_global' => $totalTentatives > 0
                ? round(($defisReussis / $totalTentatives) * 100, 2)
                : 0.0,
            'score_moyen_global' => $scoreMoyenGlobal !== null ? round((float) $scoreMoyenGlobal, 2) : 0.0,
            'conversations_ia' => $conversations,
            'notifications_en_attente' => $notifEnAttente,
        ];
    }

    // -------------------------------------------------------------------------
    // B. Statistiques par groupe
    // -------------------------------------------------------------------------

    public function statistiquesGroupe(int $idGroupe): array
    {
        // Étudiants actifs dans le groupe
        $etudiantsActifs = DB::table('appartenance_groupe')
            ->where('idGroupe', $idGroupe)
            ->where('statutAppartenanceGroupe', 'ACTIF')
            ->count();

        // Étudiants ayant au moins une tentative dans ce groupe
        $etudiantsCommences = DB::table('tentative as t')
            ->join('appartenance_groupe as ag', 'ag.idUtilisateur', '=', 't.idUtilisateur')
            ->where('ag.idGroupe', $idGroupe)
            ->where('ag.statutAppartenanceGroupe', 'ACTIF')
            ->distinct('t.idUtilisateur')
            ->count('t.idUtilisateur');

        // Étudiants ayant au moins une salle TERMINEE dans ce groupe
        $etudiantsTermines = DB::table('progression_etudiant as pe')
            ->join('appartenance_groupe as ag', 'ag.idUtilisateur', '=', 'pe.idUtilisateur')
            ->where('ag.idGroupe', $idGroupe)
            ->where('ag.statutAppartenanceGroupe', 'ACTIF')
            ->where('pe.statutProgressionEtudiant', 'TERMINEE')
            ->distinct('pe.idUtilisateur')
            ->count('pe.idUtilisateur');

        // Score moyen des tentatives terminées dans ce groupe
        $scoreMoyen = DB::table('tentative as t')
            ->join('appartenance_groupe as ag', 'ag.idUtilisateur', '=', 't.idUtilisateur')
            ->where('ag.idGroupe', $idGroupe)
            ->where('ag.statutAppartenanceGroupe', 'ACTIF')
            ->whereIn('t.statutTentative', ['REUSSIE', 'ECHOUEE'])
            ->avg('t.scoreTentative');

        // Tentatives totales du groupe
        $totalTentatives = DB::table('tentative as t')
            ->join('appartenance_groupe as ag', 'ag.idUtilisateur', '=', 't.idUtilisateur')
            ->where('ag.idGroupe', $idGroupe)
            ->where('ag.statutAppartenanceGroupe', 'ACTIF')
            ->count();

        $defisReussis = DB::table('tentative as t')
            ->join('appartenance_groupe as ag', 'ag.idUtilisateur', '=', 't.idUtilisateur')
            ->where('ag.idGroupe', $idGroupe)
            ->where('ag.statutAppartenanceGroupe', 'ACTIF')
            ->where('t.statutTentative', 'REUSSIE')
            ->count();

        // Salles terminées au total par les étudiants du groupe
        $sallesTerminees = DB::table('progression_etudiant as pe')
            ->join('appartenance_groupe as ag', 'ag.idUtilisateur', '=', 'pe.idUtilisateur')
            ->where('ag.idGroupe', $idGroupe)
            ->where('ag.statutAppartenanceGroupe', 'ACTIF')
            ->where('pe.statutProgressionEtudiant', 'TERMINEE')
            ->count();

        // Étudiants avec au moins une difficulté détectée (niveau MOYEN ou ELEVE)
        $etudiantsEnDifficulte = DB::table('difficulte_etudiant as de')
            ->join('appartenance_groupe as ag', 'ag.idUtilisateur', '=', 'de.idUtilisateur')
            ->where('ag.idGroupe', $idGroupe)
            ->where('ag.statutAppartenanceGroupe', 'ACTIF')
            ->whereIn('de.niveauDifficulte', ['MOYEN', 'ELEVE'])
            ->where('de.statutDifficulteEtudiant', '!=', 'SURMONTEE')
            ->distinct('de.idUtilisateur')
            ->count('de.idUtilisateur');

        // Nombre de défis distincts tentés (pour calcul du ratio)
        $nbDefisTentes = DB::table('tentative as t')
            ->join('appartenance_groupe as ag', 'ag.idUtilisateur', '=', 't.idUtilisateur')
            ->where('ag.idGroupe', $idGroupe)
            ->where('ag.statutAppartenanceGroupe', 'ACTIF')
            ->distinct('t.idDefi')
            ->count('t.idDefi');

        return [
            'idGroupe' => $idGroupe,
            'etudiants_actifs' => $etudiantsActifs,
            'etudiants_commences' => $etudiantsCommences,
            'etudiants_termines' => $etudiantsTermines,
            'score_moyen' => $scoreMoyen !== null ? round((float) $scoreMoyen, 2) : 0.0,
            'taux_reussite' => $totalTentatives > 0
                ? round(($defisReussis / $totalTentatives) * 100, 2)
                : 0.0,
            'tentatives_total' => $totalTentatives,
            'tentatives_moyennes_par_defi' => $nbDefisTentes > 0
                ? round($totalTentatives / $nbDefisTentes, 2)
                : 0.0,
            'salles_terminees' => $sallesTerminees,
            'etudiants_en_difficulte' => $etudiantsEnDifficulte,
        ];
    }

    // -------------------------------------------------------------------------
    // C. Statistiques par étudiant
    // -------------------------------------------------------------------------

    public function statistiquesEtudiant(int $idUtilisateur): array
    {
        $totalTentatives = DB::table('tentative')
            ->where('idUtilisateur', $idUtilisateur)
            ->whereIn('statutTentative', ['REUSSIE', 'ECHOUEE'])
            ->count();

        $defisReussis = DB::table('tentative')
            ->where('idUtilisateur', $idUtilisateur)
            ->where('statutTentative', 'REUSSIE')
            ->count();

        $defisEchoues = DB::table('tentative')
            ->where('idUtilisateur', $idUtilisateur)
            ->where('statutTentative', 'ECHOUEE')
            ->count();

        $scoreMoyen = DB::table('tentative')
            ->where('idUtilisateur', $idUtilisateur)
            ->whereIn('statutTentative', ['REUSSIE', 'ECHOUEE'])
            ->avg('scoreTentative');

        $nbIndices = DB::table('utilisation_indice')
            ->where('idUtilisateur', $idUtilisateur)
            ->count();

        // Solde des étoiles via la vue SQL ou calcul direct
        $soldeEtoiles = (int) DB::table('transaction_etoile')
            ->where('idUtilisateur', $idUtilisateur)
            ->selectRaw("SUM(CASE WHEN typeTransaction = 'GAIN' THEN nombre WHEN typeTransaction = 'PERTE' THEN -nombre ELSE 0 END) as solde")
            ->value('solde');

        $sallesTerminees = DB::table('progression_etudiant')
            ->where('idUtilisateur', $idUtilisateur)
            ->where('statutProgressionEtudiant', 'TERMINEE')
            ->count();

        // Niveau initial du test de positionnement
        $niveauInitial = DB::table('resultat_positionnement')
            ->where('idUtilisateur', $idUtilisateur)
            ->orderBy('datePassage', 'asc')
            ->value('niveauEstime');

        // Difficultés pédagogiques actives
        $difficultes = DB::table('difficulte_etudiant')
            ->where('idUtilisateur', $idUtilisateur)
            ->where('statutDifficulteEtudiant', '!=', 'SURMONTEE')
            ->select('niveauDifficulte', 'statutDifficulteEtudiant', 'nombreOccurrences')
            ->get();

        // Maîtrise des notions
        $maitrises = DB::table('maitrise_notion')
            ->where('idUtilisateur', $idUtilisateur)
            ->select('niveauMaitrise', DB::raw('count(*) as nb'))
            ->groupBy('niveauMaitrise')
            ->pluck('nb', 'niveauMaitrise')
            ->toArray();

        return [
            'idUtilisateur' => $idUtilisateur,
            'defis_realises' => $totalTentatives,
            'defis_reussis' => $defisReussis,
            'defis_echoues' => $defisEchoues,
            'taux_reussite' => $totalTentatives > 0
                ? round(($defisReussis / $totalTentatives) * 100, 2)
                : 0.0,
            'score_moyen' => $scoreMoyen !== null ? round((float) $scoreMoyen, 2) : 0.0,
            'tentatives_total' => $totalTentatives,
            'indices_utilises' => $nbIndices,
            'solde_etoiles' => max(0, $soldeEtoiles),
            'salles_terminees' => $sallesTerminees,
            'niveau_initial' => $niveauInitial,
            'difficultes_actives' => $difficultes,
            'maitrise_notions' => $maitrises,
        ];
    }

    // -------------------------------------------------------------------------
    // D. Analyse des défis
    // -------------------------------------------------------------------------

    public function analyseDefis(int $limite = 10): array
    {
        // Défis les plus réussis
        $plusReussis = DB::table('tentative as t')
            ->join('defi as d', 'd.idDefi', '=', 't.idDefi')
            ->where('t.statutTentative', 'REUSSIE')
            ->groupBy('t.idDefi', 'd.titreDefi')
            ->orderByDesc('nb_reussites')
            ->limit($limite)
            ->select('t.idDefi', 'd.titreDefi', DB::raw('count(*) as nb_reussites'))
            ->get();

        // Défis les plus échoués
        $plusEchoues = DB::table('tentative as t')
            ->join('defi as d', 'd.idDefi', '=', 't.idDefi')
            ->where('t.statutTentative', 'ECHOUEE')
            ->groupBy('t.idDefi', 'd.titreDefi')
            ->orderByDesc('nb_echecs')
            ->limit($limite)
            ->select('t.idDefi', 'd.titreDefi', DB::raw('count(*) as nb_echecs'))
            ->get();

        // Défis avec le plus de tentatives
        $plusTentatives = DB::table('tentative as t')
            ->join('defi as d', 'd.idDefi', '=', 't.idDefi')
            ->groupBy('t.idDefi', 'd.titreDefi')
            ->orderByDesc('nb_tentatives')
            ->limit($limite)
            ->select('t.idDefi', 'd.titreDefi', DB::raw('count(*) as nb_tentatives'))
            ->get();

        // Défis nécessitant le plus d'indices
        $plusIndices = DB::table('utilisation_indice as ui')
            ->join('indice as i', 'i.idIndice', '=', 'ui.idIndice')
            ->join('defi as d', 'd.idDefi', '=', 'i.idDefi')
            ->groupBy('d.idDefi', 'd.titreDefi')
            ->orderByDesc('nb_indices')
            ->limit($limite)
            ->select('d.idDefi', 'd.titreDefi', DB::raw('count(*) as nb_indices'))
            ->get();

        // Salles avec le plus de difficultés (tentatives échouées par salle)
        $sallesDifficiles = DB::table('tentative as t')
            ->join('defi as d', 'd.idDefi', '=', 't.idDefi')
            ->join('salle_jeu as s', 's.idSalle', '=', 'd.idSalle')
            ->where('t.statutTentative', 'ECHOUEE')
            ->groupBy('d.idSalle', 's.nomSalle')
            ->orderByDesc('nb_echecs')
            ->limit($limite)
            ->select('d.idSalle', 's.nomSalle', DB::raw('count(*) as nb_echecs'))
            ->get();

        return [
            'defis_plus_reussis' => $plusReussis,
            'defis_plus_echoues' => $plusEchoues,
            'defis_plus_tentatives' => $plusTentatives,
            'defis_plus_indices' => $plusIndices,
            'salles_plus_difficiles' => $sallesDifficiles,
        ];
    }
}
