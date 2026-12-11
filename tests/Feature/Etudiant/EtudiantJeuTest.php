<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\ChoixPersonnage;
use App\Models\Cours;
use App\Models\EtapeParcours;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\PersonnageIA;
use App\Models\ProgressionEtudiant;
use App\Models\SalleJeu;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tests\Support\CreatesPhase4Fixtures;

class EtudiantJeuTest extends TestCase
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
    protected PersonnageIA $personnage1;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->admin = $this->phase4User([
            'role' => 'ADMIN',
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = $this->phase4User([
            'role' => 'ETUDIANT',
            'statutUtilisateur' => 1,
        ]);

        $this->cours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => 'PUBLIE',
        ]);

        $this->parcours = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours Gamifié',
            'statutParcours' => 'ACTIF',
        ]);

        $chapitre1 = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 1]);
        $chapitre2 = $this->phase4Chapter(['idCours' => $this->cours->idCours, 'ordreChapitre' => 2]);

        $this->salle1 = SalleJeu::create([
            'idChapitre' => $chapitre1->idChapitre,
            'nomSalle' => 'Salle Niveau 1',
            'ordreSalleJeu' => 1,
            'typeSalle' => 'NIVEAU',
        ]);

        $this->salle2 = SalleJeu::create([
            'idChapitre' => $chapitre2->idChapitre,
            'nomSalle' => 'Salle Niveau 2',
            'ordreSalleJeu' => 2,
            'typeSalle' => 'NIVEAU',
        ]);

        EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $this->salle1->idSalle,
            'ordreEtapeParcours' => 1,
        ]);

        EtapeParcours::create([
            'idParcours' => $this->parcours->idParcours,
            'idSalle' => $this->salle2->idSalle,
            'ordreEtapeParcours' => 2,
        ]);

        $this->groupe = Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $this->parcours->idParcours,
            'nomGroupe' => 'Groupe Alpha',
            'statutGroupe' => 'ACTIF',
        ]);

        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);

        $this->personnage1 = PersonnageIA::create([
            'nomPersonnageIA' => 'Kaelen le Mage',
            'typePersonnage' => 'MASCULIN',
            'descriptionPersonnageIA' => 'Un compagnon de test.',
            'imagePersonnage' => 'personnages/images/mage.png',
        ]);
    }

    public function test_student_can_view_parcours_and_progression_is_initialized(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')->getJson('/api/etudiant/mon-parcours');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.parcours.idParcours', $this->parcours->idParcours)
            ->assertJsonCount(2, 'data.etapes');

        // Étape 1 doit être DEBLOQUEE
        $response->assertJsonPath('data.etapes.0.progression.statutProgression', 'DEBLOQUEE');
        // Étape 2 doit être VERROUILLEE
        $response->assertJsonPath('data.etapes.1.progression.statutProgression', 'VERROUILLEE');

        $this->assertDatabaseHas('progression_etudiant', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $this->salle1->idSalle,
            'statutProgressionEtudiant' => 'DEBLOQUEE',
        ]);

        $this->assertDatabaseHas('progression_etudiant', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idSalle' => $this->salle2->idSalle,
            'statutProgressionEtudiant' => 'VERROUILLEE',
        ]);
    }

    public function test_student_can_list_available_ai_characters(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')->getJson('/api/etudiant/personnages-ia');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nomPersonnageIA', 'Kaelen le Mage');
    }

    public function test_student_can_choose_character_once(): void
    {
        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson('/api/etudiant/choix-personnage', [
            'idPersonnage' => $this->personnage1->idPersonnage,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.idPersonnage', $this->personnage1->idPersonnage);

        $this->assertDatabaseHas('choix_personnage', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idPersonnage' => $this->personnage1->idPersonnage,
        ]);

        $this->etudiant->refresh();
        $this->assertNotNull($this->etudiant->dateChoixPersonnage);
    }

    public function test_student_cannot_choose_a_nonexistent_character(): void
    {
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson('/api/etudiant/choix-personnage', [
                'idPersonnage' => 999999,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['idPersonnage']);

        $this->assertDatabaseMissing('choix_personnage', [
            'idUtilisateur' => $this->etudiant->idUtilisateur,
        ]);
    }

    public function test_student_cannot_choose_character_twice_409_conflict(): void
    {
        // Premier choix
        $this->actingAs($this->etudiant, 'sanctum')->postJson('/api/etudiant/choix-personnage', [
            'idPersonnage' => $this->personnage1->idPersonnage,
        ])->assertStatus(201);

        // Deuxième choix -> 409 Conflict (RG-59)
        $response2 = $this->actingAs($this->etudiant, 'sanctum')->postJson('/api/etudiant/choix-personnage', [
            'idPersonnage' => $this->personnage1->idPersonnage,
        ]);

        $response2->assertStatus(409);
    }

    public function test_student_cannot_modify_chosen_character(): void
    {
        // Un étudiant ayant déjà fait un choix ne peut ni le changer ni ré-envoyer un choix différent
        $personnage2 = PersonnageIA::create([
            'nomPersonnageIA' => 'Aria l\'Archère',
            'typePersonnage' => 'FEMININ',
            'descriptionPersonnageIA' => 'Une alliée de test.',
            'imagePersonnage' => 'personnages/images/archere.png',
        ]);

        $this->actingAs($this->etudiant, 'sanctum')->postJson('/api/etudiant/choix-personnage', [
            'idPersonnage' => $this->personnage1->idPersonnage,
        ])->assertStatus(201);

        $response = $this->actingAs($this->etudiant, 'sanctum')->postJson('/api/etudiant/choix-personnage', [
            'idPersonnage' => $personnage2->idPersonnage,
        ]);

        $response->assertStatus(409);
    }

    public function test_student_cannot_access_parcours_without_active_group(): void
    {
        $autreEtudiant = $this->phase4User([
            'role' => 'ETUDIANT',
            'statutUtilisateur' => 1,
        ]);

        // Cet étudiant n'a pas d'appartenance de groupe
        $response = $this->actingAs($autreEtudiant, 'sanctum')->getJson('/api/etudiant/mon-parcours');

        $response->assertStatus(403);
    }

    public function test_student_is_denied_when_group_course_and_parcours_course_do_not_match(): void
    {
        $autreCours = $this->phase4Course([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'statutCours' => 'PUBLIE',
        ]);
        $autreParcours = Parcours::create([
            'idCours' => $autreCours->idCours,
            'nomParcours' => 'Parcours d’un autre cours',
            'statutParcours' => 'ACTIF',
        ]);
        $etudiant = $this->phase4User(['role' => 'ETUDIANT']);
        $groupeIncoherent = Groupe::create([
            'idCours' => $this->cours->idCours,
            'idParcours' => $autreParcours->idParcours,
            'nomGroupe' => 'Groupe incohérent',
            'statutGroupe' => 'ACTIF',
        ]);
        AppartenanceGroupe::create([
            'idUtilisateur' => $etudiant->idUtilisateur,
            'idGroupe' => $groupeIncoherent->idGroupe,
            'dateDebutAppartenanceGroupe' => now(),
            'statutAppartenanceGroupe' => 'ACTIF',
        ]);

        $this->actingAs($etudiant, 'sanctum')
            ->getJson('/api/etudiant/mon-parcours')
            ->assertStatus(403);
    }

    public function test_student_cannot_consult_another_group_parcours(): void
    {
        // Un deuxième groupe avec un autre parcours
        $parcours2 = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours Secret Groupe 2',
            'statutParcours' => 'ACTIF',
        ]);

        $autreEtudiant = $this->phase4User([
            'role' => 'ETUDIANT',
            'statutUtilisateur' => 1,
        ]);

        // L'étudiant connecté ne reçoit STRICTEMENT que les données de son propre groupe actif
        $response = $this->actingAs($this->etudiant, 'sanctum')->getJson('/api/etudiant/mon-parcours');

        $response->assertStatus(200)
            ->assertJsonPath('data.parcours.idParcours', $this->parcours->idParcours)
            ->assertJsonMissing(['idParcours' => $parcours2->idParcours])
            ->assertJsonMissing(['nomParcours' => 'Parcours Secret Groupe 2']);
    }

    public function test_student_cannot_read_progress_for_a_room_outside_their_parcours(): void
    {
        $parcoursAutre = Parcours::create([
            'idCours' => $this->cours->idCours,
            'nomParcours' => 'Parcours privé',
            'statutParcours' => 'ACTIF',
        ]);
        $salleAutre = SalleJeu::create([
            'nomSalle' => 'Salle privée',
            'ordreSalleJeu' => 1,
            'typeSalle' => SalleJeu::TYPE_TEST_FINAL,
        ]);
        EtapeParcours::create([
            'idParcours' => $parcoursAutre->idParcours,
            'idSalle' => $salleAutre->idSalle,
            'ordreEtapeParcours' => 1,
        ]);

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/etudiant/progress/rooms/{$salleAutre->idSalle}")
            ->assertStatus(403);

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/etudiant/progress/rooms/{$this->salle1->idSalle}")
            ->assertStatus(200);
    }

    public function test_student_can_retrieve_chosen_character(): void
    {
        // Avant choix -> null
        $this->actingAs($this->etudiant, 'sanctum')->getJson('/api/etudiant/choix-personnage')
            ->assertStatus(200)
            ->assertJsonPath('data', null);

        // Choix
        $this->actingAs($this->etudiant, 'sanctum')->postJson('/api/etudiant/choix-personnage', [
            'idPersonnage' => $this->personnage1->idPersonnage,
        ]);

        // Après choix -> personnage
        $this->actingAs($this->etudiant, 'sanctum')->getJson('/api/etudiant/choix-personnage')
            ->assertStatus(200)
            ->assertJsonPath('data.nomPersonnageIA', 'Kaelen le Mage');
    }
}
