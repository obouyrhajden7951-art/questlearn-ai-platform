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

class LessonPdfAndBlocksTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Chapitre $chapitre;
    private Lecon $lecon;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Pdf',
            'email' => 'admin.pdf@questlearn.test',
            'motDePasse' => 'AdminSecret123!',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Student',
            'prenomUtilisateur' => 'Pdf',
            'email' => 'student.pdf@questlearn.test',
            'motDePasse' => 'StudentSecret123!',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $cours = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Systèmes d’Exploitation',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);

        $parcours = Parcours::create([
            'idCours' => $cours->idCours,
            'nomParcours' => 'Parcours OS',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);

        $groupe = Groupe::create([
            'idCours' => $cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe OS',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $groupe->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        $this->chapitre = Chapitre::create([
            'idCours' => $cours->idCours,
            'titreChapitre' => 'Gestion Mémoire',
            'ordreChapitre' => 1,
            'statutPublication' => Chapitre::STATUT_PUBLIE,
        ]);

        $this->lecon = Lecon::create([
            'idChapitre' => $this->chapitre->idChapitre,
            'titreLecon' => 'Pagination & Mémoire Virtuelle',
            'contenuLecon' => 'Introduction à la pagination.',
            'ordreLecon' => 1,
            'statutPublication' => Lecon::STATUT_PUBLIE,
            'blocsInteractifs' => [
                [
                    'id' => 'quiz-1',
                    'type' => 'quiz',
                    'titre' => 'Que traduit la MMU ?',
                    'options' => ['Adresses virtuelles en physiques', 'Fichiers JPG'],
                    'correctIndex' => 0,
                    'explication' => 'La MMU traduit les adresses virtuelles vers la RAM.',
                ],
            ],
        ]);
    }

    public function test_pdf_upload_validates_real_pdf_header_and_blocks_fake_pdf(): void
    {
        $fakePdf = UploadedFile::fake()->createWithContent('malicious.pdf', '<?php system($_GET["c"]); ?>');

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/lecons/{$this->lecon->idLecon}/ressources", [
                'titreRessource' => 'Faux PDF',
                'typeRessource' => Ressource::TYPE_PDF,
                'fichier' => $fakePdf,
            ])
            ->assertStatus(422);

        $realPdf = UploadedFile::fake()->createWithContent('cours.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
        $uploadRes = $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/lecons/{$this->lecon->idLecon}/ressources", [
                'titreRessource' => 'Support Mémoire PDF',
                'typeRessource' => Ressource::TYPE_PDF,
                'estTelechargeable' => false,
                'fichier' => $realPdf,
            ])
            ->assertStatus(201);

        $ressourceId = (int) $uploadRes->json('ressource.idRessource');

        // Lecture inline autorisée, téléchargement direct bloqué si estTelechargeable = false
        $this->actingAs($this->etudiant, 'sanctum')
            ->get("/api/etudiant/ressources/{$ressourceId}/fichier?inline=1")
            ->assertOk();

        $this->actingAs($this->etudiant, 'sanctum')
            ->get("/api/etudiant/ressources/{$ressourceId}/fichier")
            ->assertStatus(403);

        // Sauvegarde & lecture de la progression PDF
        $this->actingAs($this->etudiant, 'sanctum')
            ->putJson("/api/etudiant/ressources/{$ressourceId}/progression-pdf", [
                'dernierePage' => 4,
                'totalPages' => 10,
            ])
            ->assertOk()
            ->assertJsonPath('progressionPdf.dernierePage', 4)
            ->assertJsonPath('progressionPdf.pourcentageLecture', 40);

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/etudiant/ressources/{$ressourceId}/progression-pdf")
            ->assertOk()
            ->assertJsonPath('progressionPdf.dernierePage', 4);
    }

    public function test_lesson_progress_interactive_blocks_and_draft_publication_controls(): void
    {
        // Vérification d'un bloc interactif de leçon
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/etudiant/lecons/{$this->lecon->idLecon}/verifier-activite", [
                'blockId' => 'quiz-1',
                'reponse' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('estCorrecte', true)
            ->assertJsonPath('blocsCompletes.0', 'quiz-1');

        // Enregistrement de la progression de leçon
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/etudiant/lecons/{$this->lecon->idLecon}/progression", [
                'statutLecon' => 'TERMINEE',
            ])
            ->assertOk()
            ->assertJsonPath('progression.statutLecon', 'TERMINEE')
            ->assertJsonPath('progression.pourcentage', 100);

        // Dépublication par admin : l'étudiant ne peut plus ouvrir la leçon brouillon, l'admin peut prévisualiser
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/lecons/{$this->lecon->idLecon}/publication", [
                'statutPublication' => 'BROUILLON',
            ])
            ->assertOk();

        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/lecons/{$this->lecon->idLecon}/preview")
            ->assertOk()
            ->assertJsonPath('preview', true);

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/etudiant/lecons/{$this->lecon->idLecon}")
            ->assertStatus(403);
    }
}
