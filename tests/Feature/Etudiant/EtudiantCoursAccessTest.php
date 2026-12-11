<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Lecon;
use App\Models\Parcours;
use App\Models\Ressource;
use App\Models\Utilisateur;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EtudiantCoursAccessTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiantAutorise;
    private Utilisateur $etudiantAutreGroupe;
    private Cours $coursPublie;
    private Cours $coursBrouillon;
    private Cours $coursAutre;
    private Chapitre $chapitre;
    private Lecon $lecon;
    private Ressource $ressource;

    protected function setUp(): void
    {
        parent::setUp();

        // Keep fake download files outside the workspace so PHP's readability
        // checks exercise the response instead of the workspace ACL sandbox.
        $this->app->useStoragePath(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'questlearn-ai-tests-' . getmypid());
        Storage::fake('local');

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'System',
            'email' => 'admin.pedago@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiantAutorise = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant',
            'prenomUtilisateur' => 'Autorise',
            'email' => 'autorise@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiantAutreGroupe = Utilisateur::create([
            'nomUtilisateur' => 'Etudiant',
            'prenomUtilisateur' => 'Autre',
            'email' => 'autre@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        // Course 1: Published and assigned to Group 1
        $this->coursPublie = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Publié Accessible',
            'descriptionCours' => 'Description du cours',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);

        $parcours1 = Parcours::create([
            'idCours' => $this->coursPublie->idCours,
            'nomParcours' => 'Parcours 1',
            'statutParcours' => 'ACTIF',
        ]);

        $groupe1 = Groupe::create([
            'idCours' => $this->coursPublie->idCours,
            'idParcours' => $parcours1->idParcours,
            'nomGroupe' => 'Groupe 1',
            'statutGroupe' => 'ACTIF',
        ]);

        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiantAutorise->idUtilisateur,
            'idGroupe' => $groupe1->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        // Course 2: In draft (same group)
        $this->coursBrouillon = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours En Brouillon',
            'statutCours' => Cours::STATUT_BROUILLON,
        ]);

        // Course 3: Published but for another group
        $this->coursAutre = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Autre Groupe',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);

        $parcoursAutre = Parcours::create([
            'idCours' => $this->coursAutre->idCours,
            'nomParcours' => 'Parcours Autre',
            'statutParcours' => 'ACTIF',
        ]);

        $groupeAutre = Groupe::create([
            'idCours' => $this->coursAutre->idCours,
            'idParcours' => $parcoursAutre->idParcours,
            'nomGroupe' => 'Groupe Autre',
            'statutGroupe' => 'ACTIF',
        ]);

        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiantAutreGroupe->idUtilisateur,
            'idGroupe' => $groupeAutre->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        // Pedagogy content under Course 1
        $this->chapitre = Chapitre::create([
            'idCours' => $this->coursPublie->idCours,
            'titreChapitre' => 'Chapitre 1',
            'ordreChapitre' => 1,
        ]);

        $this->lecon = Lecon::create([
            'idChapitre' => $this->chapitre->idChapitre,
            'titreLecon' => 'Leçon 1',
            'contenuLecon' => 'Contenu secret pédagogique',
            'ordreLecon' => 1,
        ]);

        $file = UploadedFile::fake()->create('fiche.pdf', 150, 'application/pdf');
        $path = $file->store('ressources_pedagogiques', 'local');

        $this->ressource = Ressource::create([
            'idLecon' => $this->lecon->idLecon,
            'titreRessource' => 'Fiche PDF',
            'typeRessource' => 'PDF',
            'cheminFichier' => $path,
        ]);
    }

    /**
     * 11. Consultation d'un cours publié par un étudiant autorisé.
     */
    public function test_authorized_student_can_view_published_course(): void
    {
        $response = $this->actingAs($this->etudiantAutorise, 'sanctum')
            ->getJson('/api/etudiant/cours');

        $response->assertStatus(200)
            ->assertJsonFragment(['titreCours' => 'Cours Publié Accessible'])
            ->assertJsonMissing(['titreCours' => 'Cours En Brouillon'])
            ->assertJsonMissing(['titreCours' => 'Cours Autre Groupe'])
            // Les chapitres sont inclus dans la liste (sélecteur de chapitre de l'assistant IA)
            ->assertJsonPath('cours.0.chapitres.0.titreChapitre', 'Chapitre 1');

        $detailResponse = $this->actingAs($this->etudiantAutorise, 'sanctum')
            ->getJson("/api/etudiant/cours/{$this->coursPublie->idCours}");

        $detailResponse->assertStatus(200)
            ->assertJsonPath('cours.titreCours', 'Cours Publié Accessible');
    }

    /**
     * 12. Refus d'accès à un cours non publié (statut BROUILLON ou ARCHIVE) (403 Forbidden).
     */
    public function test_student_cannot_access_unpublished_course(): void
    {
        $response = $this->actingAs($this->etudiantAutorise, 'sanctum')
            ->getJson("/api/etudiant/cours/{$this->coursBrouillon->idCours}");

        $response->assertStatus(403);
    }

    /**
     * 13. Refus d'accès à un cours non associé au groupe de l'étudiant (403 Forbidden).
     */
    public function test_student_cannot_access_course_from_another_group(): void
    {
        // etudiantAutorise belongs to Group 1, attempting to access Group Autre's course
        $response = $this->actingAs($this->etudiantAutorise, 'sanctum')
            ->getJson("/api/etudiant/cours/{$this->coursAutre->idCours}");

        $response->assertStatus(403);
    }

    /**
     * Test authorized student can view chapter, lesson and download resource.
     */
    public function test_authorized_student_can_view_chapter_lesson_and_download_resource(): void
    {
        // View chapter
        $chapResponse = $this->actingAs($this->etudiantAutorise, 'sanctum')
            ->getJson("/api/etudiant/chapitres/{$this->chapitre->idChapitre}");
        $chapResponse->assertStatus(200)
            ->assertJsonPath('chapitre.titreChapitre', 'Chapitre 1');

        // View lesson
        $leconResponse = $this->actingAs($this->etudiantAutorise, 'sanctum')
            ->getJson("/api/etudiant/lecons/{$this->lecon->idLecon}");
        $leconResponse->assertStatus(200)
            ->assertJsonPath('lecon.titreLecon', 'Leçon 1');

        // Download resource
        $dlResponse = $this->actingAs($this->etudiantAutorise, 'sanctum')
            ->get("/api/etudiant/ressources/{$this->ressource->idRessource}/fichier");
        $dlResponse->assertStatus(200)
            ->assertHeader('content-disposition');
    }

    /**
     * Test student from another group cannot download resource.
     */
    public function test_unauthorized_student_cannot_download_resource(): void
    {
        $dlResponse = $this->actingAs($this->etudiantAutreGroupe, 'sanctum')
            ->get("/api/etudiant/ressources/{$this->ressource->idRessource}/fichier");

        $dlResponse->assertStatus(403);
    }
}
