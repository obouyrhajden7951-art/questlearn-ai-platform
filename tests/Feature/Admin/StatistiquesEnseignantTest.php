<?php

namespace Tests\Feature\Admin;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Statistiques enseignant : défis les plus difficiles, étudiants bloqués,
 * export CSV et dimension salle/chapitre.
 */
class StatistiquesEnseignantTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Defi $defi;
    private SalleJeu $salle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin', 'prenomUtilisateur' => 'Prof', 'email' => 'admin.stats@questlearn.test',
            'motDePasse' => 'Password123!', 'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1, 'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);
        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Bloqué', 'prenomUtilisateur' => 'Etudiant', 'email' => 'etudiant.stats@questlearn.test',
            'motDePasse' => 'Password123!', 'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1, 'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);

        $cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Stats', 'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $chapitre = Chapitre::create(['idCours' => $cours->idCours, 'titreChapitre' => 'Chapitre Stats', 'ordreChapitre' => 1, 'statutPublication' => Chapitre::STATUT_PUBLIE]);
        $this->salle = SalleJeu::create(['idChapitre' => $chapitre->idChapitre, 'nomSalle' => 'Salle Stats', 'ordreSalleJeu' => 1, 'typeSalle' => SalleJeu::TYPE_NIVEAU]);
        $parcours = Parcours::create(['idCours' => $cours->idCours, 'nomParcours' => 'Parcours Stats', 'statutParcours' => Parcours::STATUT_ACTIF]);
        \App\Models\EtapeParcours::create(['idParcours' => $parcours->idParcours, 'idSalle' => $this->salle->idSalle, 'ordreEtapeParcours' => 1]);
        $groupe = Groupe::create(['idCours' => $cours->idCours, 'idParcours' => $parcours->idParcours, 'nomGroupe' => 'Groupe Stats', 'statutGroupe' => Groupe::STATUT_ACTIF]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur, 'idGroupe' => $groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(), 'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        $this->defi = Defi::create([
            'idSalle' => $this->salle->idSalle, 'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'titreDefi' => 'Défi très difficile', 'consigne' => 'Essaie', 'typeDefi' => Defi::TYPE_QCM,
            'contenuConfiguration' => [], 'scoreMinimum' => 8,
            'statutValidation' => Defi::STATUT_VALIDE, 'dateValidation' => now(),
        ]);

        // 3 échecs sans réussite → étudiant bloqué + défi difficile.
        for ($i = 0; $i < 3; $i++) {
            Tentative::create([
                'idUtilisateur' => $this->etudiant->idUtilisateur,
                'idDefi' => $this->defi->idDefi,
                'dateDebutTentative' => now()->subMinutes(10 - $i),
                'dateFinTentative' => now()->subMinutes(9 - $i),
                'scoreTentative' => 2,
                'statutTentative' => Tentative::STATUT_ECHOUEE,
            ]);
        }
    }

    public function test_admin_identifie_les_defis_difficiles_et_les_etudiants_bloques(): void
    {
        Sanctum::actingAs($this->admin);

        $challenges = $this->getJson('/api/admin/statistics/challenges')->assertStatus(200);
        $challenges->assertJsonStructure(['data' => ['defis_plus_difficiles']]);
        $difficiles = collect($challenges->json('data.defis_plus_difficiles'));
        $ligne = $difficiles->firstWhere('idDefi', $this->defi->idDefi);
        $this->assertNotNull($ligne);
        $this->assertSame(100.0, (float) $ligne['taux_echec']);

        $this->getJson('/api/admin/statistics/blocked-students')
            ->assertStatus(200)
            ->assertJsonPath('data.0.idUtilisateur', $this->etudiant->idUtilisateur)
            ->assertJsonPath('data.0.idDefi', $this->defi->idDefi)
            ->assertJsonPath('data.0.nb_echecs', 3);

        $this->getJson('/api/admin/statistics/chapters')
            ->assertStatus(200)
            ->assertJsonPath('data.0.titreChapitre', 'Chapitre Stats');

        $this->getJson('/api/admin/statistics/rooms')
            ->assertStatus(200)
            ->assertJsonPath('data.0.nomSalle', 'Salle Stats');
    }

    public function test_export_csv_des_resultats(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/admin/statistics/export?type=defis')->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Défi très difficile', (string) $response->getContent());

        foreach (['etudiants', 'groupes', 'salles', 'tentatives'] as $type) {
            $this->getJson("/api/admin/statistics/export?type={$type}")->assertStatus(200);
        }

        $this->getJson('/api/admin/statistics/export?type=invalide')->assertStatus(422);
    }

    public function test_etudiant_ne_peut_pas_consulter_les_statistiques_admin(): void
    {
        Sanctum::actingAs($this->etudiant);

        $this->getJson('/api/admin/statistics/challenges')->assertStatus(403);
        $this->getJson('/api/admin/statistics/blocked-students')->assertStatus(403);
        $this->getJson('/api/admin/statistics/export?type=defis')->assertStatus(403);
    }
}
