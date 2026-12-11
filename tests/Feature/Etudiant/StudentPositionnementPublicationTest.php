<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\OptionTest;
use App\Models\Parcours;
use App\Models\QuestionTest;
use App\Models\TestPositionnement;
use App\Models\Utilisateur;
use Tests\TestCase;

/**
 * Seuls les tests publiés sont visibles et passables par les étudiants.
 */
class StudentPositionnementPublicationTest extends TestCase
{
    private Utilisateur $etudiant;
    private TestPositionnement $brouillon;
    private QuestionTest $question;
    private OptionTest $correctOption;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin', 'prenomUtilisateur' => 'Pub',
            'email' => 'admin.pub@questlearn.ai', 'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN, 'statutUtilisateur' => 1,
        ]);
        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Alice', 'prenomUtilisateur' => 'Pub',
            'email' => 'alice.pub@questlearn.ai', 'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT, 'statutUtilisateur' => 1,
        ]);
        $cours = Cours::create([
            'idUtilisateurCreateur' => $admin->idUtilisateur,
            'titreCours' => 'Cours publication',
            'statutCours' => 'PUBLIE',
        ]);
        $parcours = Parcours::create([
            'idCours' => $cours->idCours, 'nomParcours' => 'Parcours pub', 'statutParcours' => 'ACTIF',
        ]);
        $groupe = Groupe::create([
            'nomGroupe' => 'Groupe pub', 'idCours' => $cours->idCours,
            'idParcours' => $parcours->idParcours, 'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        $this->brouillon = TestPositionnement::create([
            'idGroupe' => $groupe->idGroupe,
            'idCours' => $cours->idCours,
            'titreTestPositionnement' => 'Test brouillon',
            'dureeMinutes' => 30,
            'statutTestPositionnement' => TestPositionnement::STATUT_BROUILLON,
        ]);
        $this->question = QuestionTest::create([
            'idTest' => $this->brouillon->idTest,
            'enonceQuestionTest' => 'Question publique ?',
            'typeQuestionTest' => 'QCM',
            'baremeQuestionTest' => 10.0,
        ]);
        $this->correctOption = OptionTest::create([
            'idQuestionTest' => $this->question->idQuestionTest,
            'texteOptionTest' => 'Bonne réponse',
            'estCorrecteOptionTest' => 1,
        ]);
    }

    public function test_draft_test_is_invisible_to_the_group_student(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/positioning-test')
            ->assertStatus(404);

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/etudiant/positioning-test/{$this->brouillon->idTest}")
            ->assertStatus(404);
    }

    public function test_draft_test_cannot_be_submitted_then_becomes_available_after_publication(): void
    {
        $payload = [
            'reponses' => [[
                'idQuestionTest' => $this->question->idQuestionTest,
                'idOptionTest' => $this->correctOption->idOptionTest,
                'contenuReponseTest' => null,
            ]],
        ];

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/etudiant/positioning-test/{$this->brouillon->idTest}/submit", $payload)
            ->assertStatus(404);

        $this->brouillon->update(['statutTestPositionnement' => TestPositionnement::STATUT_PUBLIE]);

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/positioning-test')
            ->assertOk()
            ->assertJsonPath('data.idTest', $this->brouillon->idTest);

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/etudiant/positioning-test/{$this->brouillon->idTest}/submit", $payload)
            ->assertStatus(201);
    }
}
