<?php

namespace Tests\Feature\Admin;

use App\Models\AppartenanceGroupe;
use App\Models\Groupe;
use App\Models\ProgressionEtudiant;
use App\Models\Tentative;
use App\Models\Utilisateur;
use App\Services\AI\Analysis\AIAnalysisService;
use App\Services\AI\Analysis\MockAnalysisProvider;
use Tests\TestCase;

class AIAnalysisTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Groupe $groupe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'AdminTest',
            'prenomUtilisateur' => 'Super',
            'email' => 'admin.ai@questlearn.ai',
            'motDePasse' => 'AdminSecret123',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Dupont',
            'prenomUtilisateur' => 'Alexandre',
            'email' => 'alex.dupont@questlearn.ai',
            'motDePasse' => 'StudentSecret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $cours = \App\Models\Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cybersécurité Fondamentale',
            'descriptionCours' => 'Bases de la sécurité applicative',
            'statutCours' => 'PUBLIE',
        ]);

        $parcours = \App\Models\Parcours::create([
            'idCours' => $cours->idCours,
            'nomParcours' => 'Parcours Débutant Cybersécurité',
            'descriptionParcours' => 'Description du parcours',
            'statutParcours' => \App\Models\Parcours::STATUT_ACTIF,
        ]);

        $this->groupe = Groupe::create([
            'idCours' => $cours->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Promo Cybersécurité 2026',
            'descriptionGroupe' => 'Promotion spécialisée sécurité',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);

        AppartenanceGroupe::create([
            'idGroupe' => $this->groupe->idGroupe,
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
            'dateAffectation' => now(),
        ]);
    }

    /**
     * Test 1: Un ADMIN peut accéder aux statistiques globales IA.
     */
    public function test_1_admin_can_get_ai_stats(): void
    {
        $response = $this->actingAs($this->admin)->getJson('/api/admin/ai/stats');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'total_analyses',
                    'students_analyzed',
                    'students_needing_attention',
                    'provider_configured',
                    'provider_name',
                    'model_name',
                ]
            ]);
    }

    /**
     * Test 2: Un ÉTUDIANT ne peut pas accéder aux statistiques globales IA (403 Forbidden).
     */
    public function test_2_student_is_forbidden_from_admin_ai_stats(): void
    {
        $response = $this->actingAs($this->etudiant)->getJson('/api/admin/ai/stats');

        $response->assertStatus(403);
    }

    /**
     * Test 3: Un ADMIN peut lister les étudiants avec filtres et recherche.
     */
    public function test_3_admin_can_list_students_for_ai_analysis(): void
    {
        $response = $this->actingAs($this->admin)->getJson('/api/admin/ai/students?q=Dupont');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonFragment([
                'email' => 'alex.dupont@questlearn.ai',
            ]);
    }

    /**
     * Test 4: Prévisualisation des données pédagogiques d'un étudiant.
     */
    public function test_4_admin_can_preview_student_pedagogical_data(): void
    {
        $response = $this->actingAs($this->admin)->getJson("/api/admin/ai/students/{$this->etudiant->idUtilisateur}/preview");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'pedagogical_data' => [
                        'etudiant',
                        'progression',
                        'evaluations',
                        'difficultes_detectees',
                        'maitrise_notions',
                    ],
                    'system_prompt_preview',
                ]
            ]);
    }

    /**
     * Test 5: Déclencher une analyse IA manuelle pour un étudiant (MockProvider).
     */
    public function test_5_admin_can_trigger_ai_analysis_for_student(): void
    {
        $response = $this->actingAs($this->admin)->postJson("/api/admin/ai/students/{$this->etudiant->idUtilisateur}/analyze", [
            'force_mock' => true,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'student_id',
                    'status',
                    'analysis' => [
                        'summary',
                        'performance_level',
                        'mastered_concepts',
                        'weak_concepts',
                        'recommendations',
                        'confidence',
                    ]
                ]
            ]);
    }

    /**
     * Test 6: Consulter l'historique des analyses d'un étudiant.
     */
    public function test_6_admin_can_view_student_analysis_history(): void
    {
        // Déclencher une analyse d'abord
        $this->actingAs($this->admin)->postJson("/api/admin/ai/students/{$this->etudiant->idUtilisateur}/analyze", [
            'force_mock' => true,
        ]);

        $response = $this->actingAs($this->admin)->getJson("/api/admin/ai/students/{$this->etudiant->idUtilisateur}/history");

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertNotEmpty($response->json('data'));
    }

    /**
     * Test 7: Un ÉTUDIANT ne peut pas déclencher une analyse IA (403).
     */
    public function test_7_student_cannot_trigger_ai_analysis(): void
    {
        $response = $this->actingAs($this->etudiant)->postJson("/api/admin/ai/students/{$this->etudiant->idUtilisateur}/analyze");

        $response->assertStatus(403);
    }

    /**
     * Test 8: Analyse d'un étudiant inexistant renvoie 404.
     */
    public function test_8_non_existent_student_returns_404(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/admin/ai/students/99999/analyze');

        $response->assertStatus(404);
    }

    /**
     * Test 9: Consulter une analyse spécifique par son identifiant.
     */
    public function test_9_admin_can_show_specific_analysis(): void
    {
        $trigger = $this->actingAs($this->admin)->postJson("/api/admin/ai/students/{$this->etudiant->idUtilisateur}/analyze", [
            'force_mock' => true,
        ]);
        $id = $trigger->json('data.id');

        $response = $this->actingAs($this->admin)->getJson("/api/admin/ai/analyses/{$id}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $id);
    }

    /**
     * Test 10: Consulter une analyse inexistante renvoie 404.
     */
    public function test_10_non_existent_analysis_returns_404(): void
    {
        $response = $this->actingAs($this->admin)->getJson('/api/admin/ai/analyses/99999');

        $response->assertStatus(404);
    }

    /**
     * Test 11: Filtrer les étudiants par statut ANALYZED et ATTENTION.
     */
    public function test_11_filter_students_by_status(): void
    {
        $this->actingAs($this->admin)->postJson("/api/admin/ai/students/{$this->etudiant->idUtilisateur}/analyze", [
            'force_mock' => true,
        ]);

        $response = $this->actingAs($this->admin)->getJson('/api/admin/ai/students?status=ANALYZED');

        $response->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertNotEmpty($response->json('data'));
    }
}
