<?php

namespace App\Services\Statistics;

use Illuminate\Support\Facades\DB;

/**
 * Service des statistiques personnelles de l'étudiant (Phase 10).
 */
class StudentStatisticsService
{
    public function __construct(private HistoriqueActiviteService $historiqueService) {}

    /**
     * Tableau de bord complet de l'étudiant connecté.
     */
    public function tableauDeBord(int $idUtilisateur): array
    {
        $user = DB::table('utilisateur')
            ->where('idUtilisateur', $idUtilisateur)
            ->select('prenomUtilisateur', 'nomUtilisateur')
            ->first();

        return [
            'prenom' => $user?->prenomUtilisateur ?? 'Étudiant',
            'indicateurs' => $this->indicateursPrincipaux($idUtilisateur),
            'progression' => $this->progressionSalles($idUtilisateur),
            'evolution_scores' => $this->evolutionScores($idUtilisateur),
            'activites_recentes' => $this->activitesRecentes($idUtilisateur),
            'prochaines_activites' => $this->prochainesActivites($idUtilisateur),
        ];
    }

    /** Retourne les prochaines activités réelles à réaliser (chapitre en cours, leçon, évaluation, escape game). */
    public function prochainesActivites(int $idUtilisateur): array
    {
        $items = [];

        $chaptersInProgress = DB::table('progression_chapitre as pc')
            ->join('chapitre as ch', 'ch.idChapitre', '=', 'pc.idChapitre')
            ->join('cours as c', 'c.idCours', '=', 'ch.idCours')
            ->where('pc.idUtilisateur', $idUtilisateur)
            ->whereIn('pc.statutProgressionChapitre', ['DEBLOQUEE', 'EN_COURS'])
            ->orderBy('ch.ordreChapitre')
            ->limit(4)
            ->select(
                'ch.idChapitre',
                'ch.idCours',
                'ch.titreChapitre',
                'c.titreCours',
                'pc.statutProgressionChapitre',
                'pc.pourcentageProgression',
                'pc.evaluationValidee',
                'pc.escapeGameDebloque',
                'pc.escapeGameTermine'
            )
            ->get();

        foreach ($chaptersInProgress as $ch) {
            if ($ch->escapeGameDebloque && ! $ch->escapeGameTermine) {
                $items[] = [
                    'type' => 'ESCAPE_GAME',
                    'titre' => "Escape Game : {$ch->titreChapitre}",
                    'sousTitre' => $ch->titreCours,
                    'route' => "/student/courses/{$ch->idCours}/chapters/{$ch->idChapitre}",
                    'pourcentage' => (int) $ch->pourcentageProgression,
                ];
            } else {
                $items[] = [
                    'type' => 'CHAPITRE',
                    'titre' => "Continuer : {$ch->titreChapitre}",
                    'sousTitre' => $ch->titreCours,
                    'route' => "/student/courses/{$ch->idCours}/chapters/{$ch->idChapitre}",
                    'pourcentage' => (int) $ch->pourcentageProgression,
                ];
            }
        }

        if ($items === []) {
            $unlockedRooms = DB::table('progression_etudiant as pe')
                ->join('salle_jeu as s', 's.idSalle', '=', 'pe.idSalle')
                ->where('pe.idUtilisateur', $idUtilisateur)
                ->whereIn('pe.statutProgressionEtudiant', ['DEBLOQUEE', 'EN_COURS'])
                ->orderBy('s.ordreSalleJeu')
                ->limit(3)
                ->select('s.idSalle', 's.nomSalle', 'pe.statutProgressionEtudiant')
                ->get();

            foreach ($unlockedRooms as $r) {
                $items[] = [
                    'type' => 'SALLE_JEU',
                    'titre' => "Mission Escape Game : {$r->nomSalle}",
                    'sousTitre' => 'Salle débloquée',
                    'route' => "/student/game/rooms/{$r->idSalle}",
                    'pourcentage' => $r->statutProgressionEtudiant === 'EN_COURS' ? 50 : 0,
                ];
            }
        }

        return $items;
    }

    // -------------------------------------------------------------------------
    // Indicateurs principaux
    // -------------------------------------------------------------------------

    public function indicateursPrincipaux(int $idUtilisateur): array
    {
        $totalTentatives = DB::table('tentative')
            ->where('idUtilisateur', $idUtilisateur)
            ->whereIn('statutTentative', ['REUSSIE', 'ECHOUEE'])
            ->count();

        $defisReussis = DB::table('tentative')
            ->where('idUtilisateur', $idUtilisateur)
            ->where('statutTentative', 'REUSSIE')
            ->count();

        $defisEchoues = $totalTentatives - $defisReussis;

        $scoreMoyen = DB::table('tentative')
            ->where('idUtilisateur', $idUtilisateur)
            ->whereIn('statutTentative', ['REUSSIE', 'ECHOUEE'])
            ->avg('scoreTentative');

        // Solde des étoiles
        $soldeEtoiles = (int) DB::table('transaction_etoile')
            ->where('idUtilisateur', $idUtilisateur)
            ->selectRaw("COALESCE(SUM(CASE WHEN typeTransaction = 'GAIN' THEN nombre WHEN typeTransaction = 'PERTE' THEN -nombre ELSE 0 END), 0) as solde")
            ->value('solde');

        // Nombre de salles du parcours du groupe de l'étudiant
        $idParcours = DB::table('appartenance_groupe as ag')
            ->join('groupe as g', 'g.idGroupe', '=', 'ag.idGroupe')
            ->join('cours as c', 'c.idCours', '=', 'g.idCours')
            ->join('parcours as p', 'p.idParcours', '=', 'g.idParcours')
            ->where('ag.idUtilisateur', $idUtilisateur)
            ->where('ag.statutAppartenanceGroupe', 'ACTIF')
            ->where('g.statutGroupe', 'ACTIF')
            ->where('c.statutCours', 'PUBLIE')
            ->whereColumn('p.idCours', 'g.idCours')
            ->where('p.statutParcours', '!=', 'BROUILLON')
            ->value('g.idParcours');

        $totalSallesParcours = $idParcours
            ? DB::table('etape_parcours')->where('idParcours', $idParcours)->count()
            : 0;

        $sallesTerminees = DB::table('progression_etudiant')
            ->where('idUtilisateur', $idUtilisateur)
            ->where('statutProgressionEtudiant', 'TERMINEE')
            ->count();

        return [
            'score_moyen' => $scoreMoyen !== null ? round((float) $scoreMoyen, 2) : 0.0,
            'defis_termines' => $totalTentatives,
            'defis_reussis' => $defisReussis,
            'defis_echoues' => $defisEchoues,
            'taux_reussite' => $totalTentatives > 0
                ? round(($defisReussis / $totalTentatives) * 100, 2)
                : 0.0,
            'salles_terminees' => $sallesTerminees,
            'salles_restantes' => max(0, $totalSallesParcours - $sallesTerminees),
            'solde_etoiles' => max(0, $soldeEtoiles),
        ];
    }

    // -------------------------------------------------------------------------
    // Progression dans les salles
    // -------------------------------------------------------------------------

    public function progressionSalles(int $idUtilisateur): array
    {
        $idParcours = DB::table('appartenance_groupe as ag')
            ->join('groupe as g', 'g.idGroupe', '=', 'ag.idGroupe')
            ->join('cours as c', 'c.idCours', '=', 'g.idCours')
            ->join('parcours as p', 'p.idParcours', '=', 'g.idParcours')
            ->where('ag.idUtilisateur', $idUtilisateur)
            ->where('ag.statutAppartenanceGroupe', 'ACTIF')
            ->where('g.statutGroupe', 'ACTIF')
            ->where('c.statutCours', 'PUBLIE')
            ->whereColumn('p.idCours', 'g.idCours')
            ->where('p.statutParcours', '!=', 'BROUILLON')
            ->value('g.idParcours');

        if (!$idParcours) {
            return ['pourcentage' => 0.0, 'salles' => [], 'total_salles' => 0];
        }

        $salles = DB::table('etape_parcours as ep')
            ->join('salle_jeu as s', 's.idSalle', '=', 'ep.idSalle')
            ->leftJoin('progression_etudiant as pe', function ($join) use ($idUtilisateur) {
                $join->on('pe.idSalle', '=', 'ep.idSalle')
                    ->where('pe.idUtilisateur', '=', $idUtilisateur);
            })
            ->where('ep.idParcours', $idParcours)
            ->orderBy('ep.ordreEtapeParcours')
            ->select(
                'ep.idSalle',
                's.nomSalle',
                's.typeSalle',
                'ep.ordreEtapeParcours',
                DB::raw("COALESCE(pe.statutProgressionEtudiant, 'VERROUILLEE') as statutProgression"),
                'pe.dateDeblocage',
                'pe.dateCompletion'
            )
            ->get();

        $totalSalles = $salles->count();
        $sallesTerminees = $salles->where('statutProgression', 'TERMINEE')->count();

        return [
            'pourcentage' => $totalSalles > 0
                ? round(($sallesTerminees / $totalSalles) * 100, 2)
                : 0.0,
            'total_salles' => $totalSalles,
            'salles_terminees' => $sallesTerminees,
            'salles' => $salles->map(fn ($s) => [
                'idSalle' => $s->idSalle,
                'nomSalle' => $s->nomSalle,
                'typeSalle' => $s->typeSalle,
                'ordre' => $s->ordreEtapeParcours,
                'statut' => $s->statutProgression,
                'dateDeblocage' => $s->dateDeblocage,
                'dateCompletion' => $s->dateCompletion,
            ])->values(),
        ];
    }

    // -------------------------------------------------------------------------
    // Évolution chronologique des scores
    // -------------------------------------------------------------------------

    public function evolutionScores(int $idUtilisateur, int $limite = 20): array
    {
        return DB::table('tentative as t')
            ->join('defi as d', 'd.idDefi', '=', 't.idDefi')
            ->join('salle_jeu as s', 's.idSalle', '=', 'd.idSalle')
            ->where('t.idUtilisateur', $idUtilisateur)
            ->whereIn('t.statutTentative', ['REUSSIE', 'ECHOUEE'])
            ->orderBy('t.dateFinTentative', 'asc')
            ->limit($limite)
            ->select(
                't.idTentative',
                't.idDefi',
                'd.titreDefi as titreDefi',
                's.nomSalle',
                't.scoreTentative',
                't.statutTentative',
                't.dateFinTentative'
            )
            ->get()
            ->map(fn ($r) => [
                'idTentative' => $r->idTentative,
                'idDefi' => $r->idDefi,
                'titreDefi' => $r->titreDefi,
                'nomSalle' => $r->nomSalle,
                'score' => (float) $r->scoreTentative,
                'statut' => $r->statutTentative,
                'date' => $r->dateFinTentative,
            ])
            ->values()
            ->all();
    }

    // -------------------------------------------------------------------------
    // Activités récentes depuis l'historique
    // -------------------------------------------------------------------------

    public function activitesRecentes(int $idUtilisateur, int $limite = 10): array
    {
        return DB::table('historique_activite')
            ->where('idEtudiant', $idUtilisateur)
            ->orderBy('dateActivite', 'desc')
            ->limit($limite)
            ->select('idActivite', 'typeActivite', 'descriptionActivite', 'dateActivite', 'donneesComplementaires', 'idSalle', 'idTentative')
            ->get()
            ->map(fn ($a) => [
                'idActivite' => $a->idActivite,
                'type' => $a->typeActivite,
                'description' => $a->descriptionActivite,
                'date' => $a->dateActivite,
                'donnees' => $a->donneesComplementaires ? json_decode($a->donneesComplementaires, true) : null,
                'idSalle' => $a->idSalle,
                'idTentative' => $a->idTentative,
            ])
            ->values()
            ->all();
    }
}
