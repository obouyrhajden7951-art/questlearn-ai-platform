<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\ChoixPersonnage;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\Groupe;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\PersonnageIA;
use App\Models\QuestionDefi;
use App\Models\SalleJeu;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

class StudentAccessSecurityTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Utilisateur $etudiantGroupePartage;
    private Utilisateur $etudiantAutreCours;
    private Cours $cours;
    private Cours $autreCours;
    private Groupe $groupe;
    private Groupe $groupePartage;
    private Groupe $autreGroupe;
    private SalleJeu $salleAccessible;
    private SalleJeu $salleVerrouillee;
    private SalleJeu $salleAutreCours;
    private Chapitre $chapitreAccessible;
    private Chapitre $chapitreAutreCours;
    private Defi $defi;
    private PersonnageIA $personnage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->phase4User(['role' => 'ADMIN', 'statutUtilisateur' => 1]);
        $this->etudiant = $this->phase4User(['role' => 'ETUDIANT', 'statutUtilisateur' => 1]);
        $this->etudiantGroupePartage = $this->phase4User(['role' => 'ETUDIANT', 'statutUtilisateur' => 1]);
        $this->etudiantAutreCours = $this->phase4User(['role' => 'ETUDIANT', 'statutUtilisateur' => 1]);

        $this->cours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);
        $this->autreCours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);

        $chapitreAccessibleSuivant = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 1]);
        $this->chapitreAccessible = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 2]);
        $this->chapitreAutreCours = $this->phase4Chapter(['idCours' => $this->autreCours->idCours, 'ordreChapitre' => 1]);

        $this->salleAccessible = $this->creerSalle($chapitreAccessibleSuivant, 'Salle ouverte', 1);
        $this->salleVerrouillee = $this->creerSalle($this->chapitreAccessible, 'Salle verrouillée', 2);
        $this->salleAutreCours = $this->creerSalle($this->chapitreAutreCours, 'Salle autre cours', 1);

        $parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours partagé',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        EtapeParcours::create([
            'idParcours' => $parcours->idParcours,
            'idSalle' => $this->salleAccessible->idSalle,
            'ordreEtapeParcours' => 1,
        ]);
        EtapeParcours::create([
            'idParcours' => $parcours->idParcours,
            'idSalle' => $this->salleVerrouillee->idSalle,
            'ordreEtapeParcours' => 2,
        ]);
        $this->groupe = $this->creerGroupe($this->cours, $parcours, 'Groupe principal');
        $this->groupePartage = $this->creerGroupe($this->cours, $parcours, 'Groupe partageant le parcours');
        $this->ajouterAuGroupe($this->etudiant, $this->groupe);
        $this->ajouterAuGroupe($this->etudiantGroupePartage, $this->groupePartage);

        $autreParcours = Parcours::create([
            'idCours' => $this->autreCours->idCours,
            'nomParcours' => 'Parcours autre cours',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);
        EtapeParcours::create([
            'idParcours' => $autreParcours->idParcours,
            'idSalle' => $this->salleAutreCours->idSalle,
            'ordreEtapeParcours' => 1,
        ]);
        $this->autreGroupe = $this->creerGroupe($this->autreCours, $autreParcours, 'Groupe autre cours');
        $this->ajouterAuGroupe($this->etudiantAutreCours, $this->autreGroupe);

        $this->defi = Defi::create([
            'idSalle' => $this->salleAccessible->idSalle,
            'titreDefi' => 'Défi sécurisé',
            'consigne' => 'Consigne sécurisée.',
            'typeDefi' => Defi::TYPE_QCM,
            'scoreMinimum' => 5,
            'contenuConfiguration' => [],
            'statutValidation' => Defi::STATUT_VALIDE,
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'dateValidation' => now(),
        ]);
        $question = QuestionDefi::create([
            'idDefi' => $this->defi->idDefi,
            'enonceQuestionDefi' => 'Question sécurisée',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);
        OptionReponse::create([
            'idQuestion' => $question->idQuestion,
            'texteOptionReponse' => 'Réponse correcte',
            'estCorrecteOptionReponse' => true,
        ]);
        OptionReponse::create([
            'idQuestion' => $question->idQuestion,
            'texteOptionReponse' => 'Réponse incorrecte',
            'estCorrecteOptionReponse' => false,
        ]);

        $this->personnage = PersonnageIA::create([
            'nomPersonnageIA' => 'Guide',
            'typePersonnage' => PersonnageIA::TYPE_FEMININ,
            'descriptionPersonnageIA' => 'Compagnon de test.',
            'imagePersonnage' => '/images/guide-test.png',
        ]);
        foreach ([$this->etudiant, $this->etudiantAutreCours] as $student) {
            ChoixPersonnage::create([
                'idUtilisateur' => $student->idUtilisateur,
                'idPersonnage' => $this->personnage->idPersonnage,
                'dateChoix' => now(),
            ]);
            $student->update(['dateChoixPersonnage' => now()]);
        }
    }

    public function test_course_chat_rejects_a_chapter_from_an_unrelated_course(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/student/ai/course-chat', ['idChapitre' => $this->chapitreAutreCours->idChapitre])
            ->assertForbidden();

        $this->assertDatabaseMissing('conversation_ia', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idChapitre' => $this->chapitreAutreCours->idChapitre,
        ]);
    }

    public function test_course_chat_accepts_a_chapter_in_the_students_published_course(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/student/ai/course-chat', ['idChapitre' => $this->chapitreAccessible->idChapitre])
            ->assertCreated()
            ->assertJsonPath('data.conversation.idChapitre', $this->chapitreAccessible->idChapitre);
    }

    public function test_companion_rejects_rooms_outside_the_students_active_path(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/student/ai/companion-chat', ['idSalle' => $this->salleAutreCours->idSalle])
            ->assertForbidden();
        $this->assertDatabaseMissing('conversation_ia', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'typeConversation' => 'COMPAGNON_JEU',
        ]);
    }

    public function test_companion_rejects_a_locked_room_in_the_students_path(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/student/ai/companion-chat', ['idSalle' => $this->salleVerrouillee->idSalle])
            ->assertForbidden();
    }

    public function test_active_membership_in_an_inactive_group_does_not_grant_course_or_game_access(): void
    {
        $this->groupe->update(['statutGroupe' => Groupe::STATUT_INACTIF]);

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/etudiant/cours/{$this->cours->idCours}")
            ->assertForbidden();
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/mon-parcours')
            ->assertForbidden();
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/student/defis/{$this->defi->idDefi}")
            ->assertForbidden();
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/student/defis/{$this->defi->idDefi}/start")
            ->assertForbidden();
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/mon-groupe')
            ->assertOk()
            ->assertJsonPath('groupe', null);
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/profil')
            ->assertOk()
            ->assertJsonPath('profil.groupeActuel', null);
    }

    public function test_group_with_course_and_parcours_mismatch_cannot_access_either_course(): void
    {
        $this->groupe->update(['idCours' => $this->autreCours->idCours]);

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/etudiant/cours/{$this->autreCours->idCours}")
            ->assertForbidden();
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/mon-parcours')
            ->assertForbidden();
    }

    public function test_second_group_on_the_shared_path_remains_authorized(): void
    {
        $this->actingAs($this->etudiantGroupePartage, 'sanctum')
            ->getJson("/api/student/defis/{$this->defi->idDefi}")
            ->assertOk()
            ->assertJsonPath('data.idDefi', $this->defi->idDefi);
    }

    private function creerSalle(Chapitre $chapitre, string $nom, int $ordre): SalleJeu
    {
        return SalleJeu::create([
            'idChapitre' => $chapitre->idChapitre,
            'nomSalle' => $nom,
            'ordreSalleJeu' => $ordre,
            'typeSalle' => SalleJeu::TYPE_NIVEAU,
        ]);
    }

    private function creerGroupe(Cours $cours, Parcours $parcours, string $nom): Groupe
    {
        return Groupe::create([
            'idCours' => $cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => $nom,
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);
    }

    private function ajouterAuGroupe(Utilisateur $student, Groupe $groupe): void
    {
        AppartenanceGroupe::create([
            'idUtilisateur' => $student->idUtilisateur,
            'idGroupe' => $groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);
    }
}
