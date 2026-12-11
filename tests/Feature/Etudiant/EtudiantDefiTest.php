<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Defi;
use App\Models\EtapeParcours;
use App\Models\Groupe;
use App\Models\OptionReponse;
use App\Models\Parcours;
use App\Models\QuestionDefi;
use App\Models\SalleJeu;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

class EtudiantDefiTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    protected Utilisateur $etudiant;
    protected Utilisateur $admin;
    protected Cours $cours;
    protected Parcours $parcours;
    protected Groupe $groupe;
    protected SalleJeu $salle1;
    protected SalleJeu $salle2;
    protected Defi $defiValide;
    protected Defi $defiNonValide;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->phase4User(['role' => 'ADMIN', 'statutUtilisateur' => 1]);
        $this->etudiant = $this->phase4User(['role' => 'ETUDIANT', 'statutUtilisateur' => 1]);

        $this->cours = $this->phase4Course(['idUtilisateurCreateur' => $this->admin->idUtilisateur, 'statutCours' => 'PUBLIE']);
        $chapitre1 = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 1]);
        $chapitre2 = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 2]);

        $this->parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours Héros',
            'statutParcours' => 'ACTIF',
        ]);

        $this->salle1 = SalleJeu::create(['idChapitre' => $chapitre1->idChapitre, 'nomSalle' => 'Salle 1', 'ordreSalleJeu' => 1, 'typeSalle' => 'NIVEAU']);
        $this->salle2 = SalleJeu::create(['idChapitre' => $chapitre2->idChapitre, 'nomSalle' => 'Salle 2', 'ordreSalleJeu' => 2, 'typeSalle' => 'NIVEAU']);

        EtapeParcours::create(['idParcours' => $this->parcours->idParcours, 'idSalle' => $this->salle1->idSalle, 'ordreEtapeParcours' => 1]);
        EtapeParcours::create(['idParcours' => $this->parcours->idParcours, 'idSalle' => $this->salle2->idSalle, 'ordreEtapeParcours' => 2]);

        $this->groupe = Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $this->parcours->idParcours,
            'nomGroupe' => 'Groupe des Héros',
            'statutGroupe' => 'ACTIF',
        ]);

        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);

        // Défi 1 : Validé
        $this->defiValide = Defi::create([
            'idSalle' => $this->salle1->idSalle,
            'titreDefi' => 'Défi Prêt et Validé',
            'consigne' => 'Consigne secrète',
            'typeDefi' => 'QCM',
            'scoreMinimum' => 5,
            'contenuConfiguration' => [
                'timerMinutes' => 10,
                'solution' => 'ConfigAnswerThatMustStayPrivate',
                'apiKey' => 'config-test-secret',
            ],
            'statutValidation' => 'VALIDE',
            'idUtilisateurValidateur' => $this->admin->idUtilisateur,
            'dateValidation' => now(),
        ]);

        $q = QuestionDefi::create([
            'idDefi' => $this->defiValide->idDefi,
            'enonceQuestionDefi' => 'Trouvez la bonne réponse',
            'typeQuestionDefi' => 'QCM',
            'baremeQuestionDefi' => 10,
            'ordreQuestionDefi' => 1,
        ]);

        OptionReponse::create([
            'idQuestion' => $q->idQuestion,
            'texteOptionReponse' => 'Réponse Correcte Secrète',
            'estCorrecteOptionReponse' => true,
        ]);

        OptionReponse::create([
            'idQuestion' => $q->idQuestion,
            'texteOptionReponse' => 'Mauvaise Réponse',
            'estCorrecteOptionReponse' => false,
        ]);

        // Défi 2 : Non Validé (A_VALIDER)
        $this->defiNonValide = Defi::create([
            'idSalle' => $this->salle2->idSalle,
            'titreDefi' => 'Défi En Attente',
            'consigne' => 'Consigne en attente',
            'typeDefi' => 'DEBUG',
            'scoreMinimum' => 7,
            'contenuConfiguration' => ['key' => 'val'],
            'statutValidation' => 'A_VALIDER',
        ]);
    }

    public function test_validated_defi_is_consultable_by_authorized_student(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')->getJson("/api/etudiant/defis/{$this->defiValide->idDefi}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.titreDefi', 'Défi Prêt et Validé');
    }

    public function test_unvalidated_defi_is_not_accessible_to_student(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')->getJson("/api/etudiant/defis/{$this->defiNonValide->idDefi}");

        $response->assertStatus(403);
    }

    public function test_correct_answers_are_never_exposed_in_student_api(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')->getJson("/api/etudiant/defis/{$this->defiValide->idDefi}");

        $response->assertStatus(200);

        // Vérifier que estCorrecteOptionReponse n'est pas présent dans la charge JSON
        $json = $response->getContent();
        $this->assertStringNotContainsString('estCorrecteOptionReponse', $json);
        $this->assertStringNotContainsString('Réponse Correcte Secrète":true', $json);
        $this->assertStringNotContainsString('ConfigAnswerThatMustStayPrivate', $json);
        $this->assertStringNotContainsString('config-test-secret', $json);
        $this->assertStringContainsString('timerMinutes', $json);
    }

    public function test_student_cannot_consult_defi_from_another_parcours(): void
    {
        // Salle d'un autre cours/parcours
        $autreCours = $this->phase4Course(['idUtilisateurCreateur' => $this->admin->idUtilisateur]);
        $autreChapitre = $this->phase4Chapter(['idCours' => $autreCours->idCours, 'ordreChapitre' => 1]);
        $autreSalle = SalleJeu::create(['idChapitre' => $autreChapitre->idChapitre, 'nomSalle' => 'Autre Salle', 'ordreSalleJeu' => 1, 'typeSalle' => 'NIVEAU']);

        $autreDefi = Defi::create([
            'idSalle' => $autreSalle->idSalle,
            'titreDefi' => 'Défi Inaccessible',
            'consigne' => 'Consigne',
            'typeDefi' => 'QCM',
            'contenuConfiguration' => ['key' => 'val'],
            'statutValidation' => 'VALIDE',
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')->getJson("/api/etudiant/defis/{$autreDefi->idDefi}");

        $response->assertStatus(403);
    }

    public function test_student_list_contains_only_valid_defis_from_their_group_path(): void
    {
        $otherCourse = $this->phase4Course(['idUtilisateurCreateur' => $this->admin->idUtilisateur]);
        $otherChapter = $this->phase4Chapter(['idCours' => $otherCourse->idCours, 'ordreChapitre' => 1]);
        $otherRoom = SalleJeu::create([
            'idChapitre' => $otherChapter->idChapitre,
            'nomSalle' => 'Salle autre groupe',
            'ordreSalleJeu' => 1,
            'typeSalle' => 'NIVEAU',
        ]);
        Defi::create([
            'idSalle' => $otherRoom->idSalle,
            'titreDefi' => 'Défi privé autre groupe',
            'consigne' => 'Ne doit pas apparaître.',
            'typeDefi' => 'QCM',
            'contenuConfiguration' => [],
            'statutValidation' => 'VALIDE',
        ]);

        $response = $this->actingAs($this->etudiant, 'sanctum')->getJson('/api/etudiant/defis');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.idDefi', $this->defiValide->idDefi);
        $this->assertStringNotContainsString('Défi privé autre groupe', $response->getContent());
        $this->assertStringNotContainsString('Défi En Attente', $response->getContent());
    }

    public function test_student_cannot_create_update_delete_or_validate_defis(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/admin/defis', [
                'idSalle' => $this->salle1->idSalle,
                'titreDefi' => 'Tentative de création',
                'consigne' => 'Consigne',
                'typeDefi' => 'QCM',
                'contenuConfiguration' => [],
            ]);
        $response->assertStatus(403);

        $this->actingAs($this->etudiant, 'sanctum')->putJson("/api/admin/defis/{$this->defiValide->idDefi}", ['titreDefi' => 'Intrusion'])
            ->assertStatus(403);
        $this->actingAs($this->etudiant, 'sanctum')->deleteJson("/api/admin/defis/{$this->defiValide->idDefi}")
            ->assertStatus(403);
        $this->actingAs($this->etudiant, 'sanctum')->postJson("/api/admin/defis/{$this->defiValide->idDefi}/valider")
            ->assertStatus(403);
    }
}
