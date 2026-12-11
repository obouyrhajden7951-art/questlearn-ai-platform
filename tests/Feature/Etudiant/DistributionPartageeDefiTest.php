<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\Groupe;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\ProgressionEtudiant;
use App\Models\QuestionDefi;
use App\Models\ReponseEtudiant;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

class DistributionPartageeDefiTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    private Utilisateur $admin;
    private Utilisateur $etudiantUn;
    private Utilisateur $etudiantDeux;
    private Utilisateur $etudiantAutreParcours;
    private Cours $cours;
    private Parcours $parcoursPartage;
    private Parcours $parcoursAutre;
    private SalleJeu $sallePartagee;
    private SalleJeu $salleAutre;
    private Defi $defiPartage;
    private Defi $defiSalleVerrouillee;
    private QuestionDefi $questionPartagee;
    private OptionReponse $optionCorrecte;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->phase4User(['role' => 'ADMIN', 'statutUtilisateur' => 1]);
        $this->etudiantUn = $this->phase4User(['role' => 'ETUDIANT', 'statutUtilisateur' => 1]);
        $this->etudiantDeux = $this->phase4User(['role' => 'ETUDIANT', 'statutUtilisateur' => 1]);
        $this->etudiantAutreParcours = $this->phase4User(['role' => 'ETUDIANT', 'statutUtilisateur' => 1]);

        $this->cours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => 'PUBLIE',
        ]);
        $chapitre = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 1]);
        $chapitreSuivant = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 2]);
        $this->sallePartagee = SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre,
            'nomSalle' => 'Salle partagée',
            'ordreSalleJeu' => 1,
            'typeSalle' => 'NIVEAU',
        ]);
        $this->salleAutre = SalleJeu::create([
            'idChapitre' => $chapitreSuivant->idChapitre,
            'nomSalle' => 'Salle autre',
            'ordreSalleJeu' => 2,
            'typeSalle' => 'NIVEAU',
        ]);

        $this->parcoursPartage = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours partagé',
            'statutParcours' => 'ACTIF',
        ]);
        EtapeParcours::create([
            'idParcours' => $this->parcoursPartage->idParcours,
            'idSalle' => $this->sallePartagee->idSalle,
            'ordreEtapeParcours' => 1,
        ]);
        EtapeParcours::create([
            'idParcours' => $this->parcoursPartage->idParcours,
            'idSalle' => $this->salleAutre->idSalle,
            'ordreEtapeParcours' => 2,
        ]);

        $this->parcoursAutre = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours sans salle partagée',
            'statutParcours' => 'ACTIF',
        ]);
        EtapeParcours::create([
            'idParcours' => $this->parcoursAutre->idParcours,
            'idSalle' => $this->salleAutre->idSalle,
            'ordreEtapeParcours' => 1,
        ]);

        $groupeUn = $this->creerGroupe($this->parcoursPartage, 'Groupe partagé 1');
        $groupeDeux = $this->creerGroupe($this->parcoursPartage, 'Groupe partagé 2');
        $groupeAutre = $this->creerGroupe($this->parcoursAutre, 'Groupe autre parcours');
        $this->ajouterAuGroupe($this->etudiantUn, $groupeUn);
        $this->ajouterAuGroupe($this->etudiantDeux, $groupeDeux);
        $this->ajouterAuGroupe($this->etudiantAutreParcours, $groupeAutre);

        $this->defiPartage = $this->creerDefi($this->sallePartagee, 'Défi partagé');
        $this->questionPartagee = QuestionDefi::create([
            'idDefi' => $this->defiPartage->idDefi,
            'enonceQuestionDefi' => 'Quelle option est correcte ?',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);
        $this->optionCorrecte = OptionReponse::create([
            'idQuestion' => $this->questionPartagee->idQuestion,
            'texteOptionReponse' => 'Bonne réponse',
            'estCorrecteOptionReponse' => true,
        ]);
        OptionReponse::create([
            'idQuestion' => $this->questionPartagee->idQuestion,
            'texteOptionReponse' => 'Mauvaise réponse',
            'estCorrecteOptionReponse' => false,
        ]);
        $this->defiSalleVerrouillee = $this->creerDefi($this->salleAutre, 'Défi salle suivante');
        $questionVerrouillee = QuestionDefi::create([
            'idDefi' => $this->defiSalleVerrouillee->idDefi,
            'enonceQuestionDefi' => 'Question suivante',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);
        OptionReponse::create([
            'idQuestion' => $questionVerrouillee->idQuestion,
            'texteOptionReponse' => 'Bonne réponse',
            'estCorrecteOptionReponse' => true,
        ]);
        OptionReponse::create([
            'idQuestion' => $questionVerrouillee->idQuestion,
            'texteOptionReponse' => 'Mauvaise réponse',
            'estCorrecteOptionReponse' => false,
        ]);
    }

    public function test_two_active_groups_on_the_same_parcours_share_the_same_defi_record(): void
    {
        foreach ([$this->etudiantUn, $this->etudiantDeux] as $student) {
            $this->actingAs($student, 'sanctum')
                ->getJson("/api/student/defis/{$this->defiPartage->idDefi}")
                ->assertOk()
                ->assertJsonPath('data.idDefi', $this->defiPartage->idDefi);
            $this->actingAs($student, 'sanctum')
                ->postJson("/api/student/defis/{$this->defiPartage->idDefi}/start")
                ->assertOk()
                ->assertJsonPath('data.idDefi', $this->defiPartage->idDefi);
        }

        $this->assertSame(1, Defi::where('idSalle', $this->sallePartagee->idSalle)->count());
        $this->assertSame(2, Tentative::where('idDefi', $this->defiPartage->idDefi)->count());
    }

    public function test_group_on_a_different_parcours_cannot_access_even_with_direct_defi_id(): void
    {
        $this->actingAs($this->etudiantAutreParcours, 'sanctum')
            ->getJson("/api/student/defis/{$this->defiPartage->idDefi}")
            ->assertForbidden();
        $this->actingAs($this->etudiantAutreParcours, 'sanctum')
            ->postJson("/api/student/defis/{$this->defiPartage->idDefi}/start")
            ->assertForbidden();

        $this->assertSame(0, Tentative::where('idUtilisateur', $this->etudiantAutreParcours->idUtilisateur)->count());
    }

    public function test_only_pedagogically_valid_and_non_retired_defis_are_accessible(): void
    {
        $this->defiPartage->update(['statutValidation' => Defi::STATUT_A_VALIDER]);
        $this->actingAs($this->etudiantUn, 'sanctum')
            ->getJson("/api/student/defis/{$this->defiPartage->idDefi}")
            ->assertForbidden();

        $this->defiPartage->update(['statutValidation' => Defi::STATUT_REFUSE]);
        $this->actingAs($this->etudiantUn, 'sanctum')
            ->getJson("/api/student/defis/{$this->defiPartage->idDefi}")
            ->assertForbidden();

        $this->defiPartage->update(['statutValidation' => Defi::STATUT_VALIDE]);
        $this->actingAs($this->etudiantUn, 'sanctum')
            ->getJson("/api/student/defis/{$this->defiPartage->idDefi}")
            ->assertOk();

        $this->defiPartage->update(['dateRetrait' => now()]);
        $this->actingAs($this->etudiantUn, 'sanctum')
            ->getJson("/api/student/defis/{$this->defiPartage->idDefi}")
            ->assertForbidden();
        $this->actingAs($this->etudiantUn, 'sanctum')
            ->postJson("/api/student/defis/{$this->defiPartage->idDefi}/start")
            ->assertForbidden();
    }

    public function test_phase_83_restoration_reopens_shared_access_without_creating_a_new_defi(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/defis/{$this->defiPartage->idDefi}/retirer")
            ->assertOk();
        $this->actingAs($this->etudiantUn, 'sanctum')
            ->getJson("/api/student/defis/{$this->defiPartage->idDefi}")
            ->assertForbidden();

        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/defis/{$this->defiPartage->idDefi}/restaurer")
            ->assertOk();
        $this->actingAs($this->etudiantUn, 'sanctum')
            ->getJson("/api/student/defis/{$this->defiPartage->idDefi}")
            ->assertOk()
            ->assertJsonPath('data.idDefi', $this->defiPartage->idDefi);

        $this->assertSame(1, Defi::where('idSalle', $this->sallePartagee->idSalle)->count());
    }

    public function test_individually_locked_room_denies_access_even_when_shared_by_active_group(): void
    {
        ProgressionEtudiant::create([
            'idUtilisateur' => $this->etudiantDeux->idUtilisateur,
            'idSalle' => $this->sallePartagee->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_VERROUILLEE,
            'dateDeblocage' => null,
        ]);

        $this->actingAs($this->etudiantDeux, 'sanctum')
            ->getJson("/api/student/defis/{$this->defiPartage->idDefi}")
            ->assertForbidden();
        $this->actingAs($this->etudiantDeux, 'sanctum')
            ->postJson("/api/student/defis/{$this->defiPartage->idDefi}/start")
            ->assertForbidden();
    }

    public function test_completing_shared_defi_changes_only_the_students_own_progress_and_history(): void
    {
        $this->actingAs($this->etudiantUn, 'sanctum')
            ->postJson("/api/student/defis/{$this->defiPartage->idDefi}/start")
            ->assertOk();
        $tentative = Tentative::where('idUtilisateur', $this->etudiantUn->idUtilisateur)
            ->where('idDefi', $this->defiPartage->idDefi)
            ->firstOrFail();

        $this->actingAs($this->etudiantUn, 'sanctum')
            ->postJson("/api/student/tentatives/{$tentative->idTentative}/reponses", [
                'idQuestion' => $this->questionPartagee->idQuestion,
                'idOption' => $this->optionCorrecte->idOption,
            ])
            ->assertCreated();
        $this->actingAs($this->etudiantUn, 'sanctum')
            ->postJson("/api/student/tentatives/{$tentative->idTentative}/submit")
            ->assertOk()
            ->assertJsonPath('data.statutTentative', Tentative::STATUT_REUSSIE);

        $progressionUn = ProgressionEtudiant::where('idUtilisateur', $this->etudiantUn->idUtilisateur)
            ->where('idSalle', $this->sallePartagee->idSalle)->firstOrFail();
        $this->assertSame(ProgressionEtudiant::STATUT_TERMINEE, $progressionUn->statutProgressionEtudiant);
        $this->assertDatabaseMissing('progression_etudiant', [
            'idUtilisateur' => $this->etudiantDeux->idUtilisateur,
            'idSalle' => $this->sallePartagee->idSalle,
            'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_TERMINEE,
        ]);
        $this->assertSame(1, Tentative::where('idUtilisateur', $this->etudiantUn->idUtilisateur)->count());
        $this->assertSame(0, Tentative::where('idUtilisateur', $this->etudiantDeux->idUtilisateur)->count());
        $this->assertSame(1, ReponseEtudiant::where('idTentative', $tentative->idTentative)->count());
    }

    public function test_student_cannot_consult_another_students_attempt_from_a_shared_defi(): void
    {
        $tentative = Tentative::create([
            'idUtilisateur' => $this->etudiantUn->idUtilisateur,
            'idDefi' => $this->defiPartage->idDefi,
            'dateDebutTentative' => now(),
            'statutTentative' => Tentative::STATUT_EN_COURS,
        ]);

        $this->actingAs($this->etudiantDeux, 'sanctum')
            ->getJson("/api/student/tentatives/{$tentative->idTentative}")
            ->assertNotFound();
        $this->actingAs($this->etudiantDeux, 'sanctum')
            ->postJson("/api/student/tentatives/{$tentative->idTentative}/submit")
            ->assertNotFound();
    }

    public function test_any_active_admin_can_manage_a_defi_without_being_its_course_creator(): void
    {
        $otherAdmin = $this->phase4User(['role' => 'ADMIN', 'statutUtilisateur' => 1]);

        $this->actingAs($otherAdmin, 'sanctum')
            ->getJson("/api/admin/defis/{$this->defiPartage->idDefi}")
            ->assertOk();
        $this->actingAs($otherAdmin, 'sanctum')
            ->putJson("/api/admin/defis/{$this->defiPartage->idDefi}", ['titreDefi' => 'Modifié par autre admin'])
            ->assertOk();
        $this->assertSame('Modifié par autre admin', $this->defiPartage->fresh()->titreDefi);
    }

    private function creerGroupe(Parcours $parcours, string $nom): Groupe
    {
        return Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => $nom,
            'statutGroupe' => 'ACTIF',
        ]);
    }

    private function ajouterAuGroupe(Utilisateur $student, Groupe $groupe): void
    {
        AppartenanceGroupe::create([
            'idUtilisateur' => $student->idUtilisateur,
            'idGroupe' => $groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);
    }

    private function creerDefi(SalleJeu $salle, string $titre): Defi
    {
        return Defi::create([
            'idSalle' => $salle->idSalle,
            'titreDefi' => $titre,
            'consigne' => 'Consigne de test.',
            'typeDefi' => Defi::TYPE_QCM,
            'scoreMinimum' => 5,
            'contenuConfiguration' => [],
            'statutValidation' => Defi::STATUT_VALIDE,
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'dateValidation' => now(),
        ]);
    }
}
