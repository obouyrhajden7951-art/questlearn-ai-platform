<?php

namespace Tests\Feature\Etudiant;

use App\Models\AppartenanceGroupe;
use App\Models\Chapitre;
use App\Models\CodeAccesCours;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\Parcours;
use App\Models\Utilisateur;
use Tests\TestCase;

class CourseCatalogAndAccessCodeTest extends TestCase
{
    private Utilisateur $admin;
    private Utilisateur $etudiant;
    private Cours $coursAutorise;
    private Cours $coursAvecCode;
    private Cours $coursAutreGroupe;
    private Groupe $groupe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Utilisateur::create([
            'nomUtilisateur' => 'Admin',
            'prenomUtilisateur' => 'Code',
            'email' => 'admin.code@questlearn.test',
            'motDePasse' => 'AdminSecret123!',
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->etudiant = Utilisateur::create([
            'nomUtilisateur' => 'Student',
            'prenomUtilisateur' => 'Catalog',
            'email' => 'student.code@questlearn.test',
            'motDePasse' => 'StudentSecret123!',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);

        $this->coursAutorise = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Ouvert au Groupe',
            'descriptionCours' => 'Accessible sans code',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);

        $this->coursAvecCode = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Protégé par Code',
            'descriptionCours' => 'Exige groupe + code',
            'statutCours' => Cours::STATUT_PUBLIE,
            'accesParCodeRequis' => true,
        ]);

        $this->coursAutreGroupe = Cours::create([
            'idUtilisateurCreateur' => $this->admin->idUtilisateur,
            'titreCours' => 'Cours Autre Groupe',
            'descriptionCours' => 'Visible au catalogue mais verrouillé',
            'statutCours' => Cours::STATUT_PUBLIE,
        ]);

        $parcours = Parcours::create([
            'idCours' => $this->coursAutorise->idCours,
            'nomParcours' => 'Parcours Principal',
            'statutParcours' => Parcours::STATUT_ACTIF,
        ]);

        $this->groupe = Groupe::create([
            'idCours' => $this->coursAutorise->idCours,
            'idParcours' => $parcours->idParcours,
            'nomGroupe' => 'Groupe Catalogue',
            'statutGroupe' => Groupe::STATUT_ACTIF,
        ]);
        $this->groupe->coursAssocies()->attach([$this->coursAutorise->idCours, $this->coursAvecCode->idCours]);

        AppartenanceGroupe::create([
            'idUtilisateur' => $this->etudiant->idUtilisateur,
            'idGroupe' => $this->groupe->idGroupe,
            'statutAppartenanceGroupe' => AppartenanceGroupe::STATUT_ACTIF,
        ]);

        Chapitre::create([
            'idCours' => $this->coursAvecCode->idCours,
            'titreChapitre' => 'Chapitre Protégé',
            'ordreChapitre' => 1,
        ]);
    }

    public function test_global_catalog_shows_all_published_courses_and_blocks_unauthorized_content(): void
    {
        $res = $this->actingAs($this->etudiant, 'sanctum')
            ->getJson('/api/etudiant/cours/catalogue')
            ->assertOk();

        $byId = collect($res->json('cours'))->keyBy('idCours');
        $this->assertTrue($byId[$this->coursAutorise->idCours]['estAccessible']);
        $this->assertFalse($byId[$this->coursAvecCode->idCours]['estAccessible']);
        $this->assertTrue($byId[$this->coursAvecCode->idCours]['codeRequis']);
        $this->assertFalse($byId[$this->coursAutreGroupe->idCours]['estAccessible']);

        // Fiche de présentation accessible, contenu complet bloqué (403)
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/etudiant/cours/{$this->coursAutreGroupe->idCours}/presentation")
            ->assertOk();

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/etudiant/cours/{$this->coursAutreGroupe->idCours}")
            ->assertStatus(403);
    }

    public function test_access_code_generation_validation_hashing_and_group_enforcement(): void
    {
        $gen = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/codes-acces', [
                'idCours' => $this->coursAvecCode->idCours,
                'idGroupe' => $this->groupe->idGroupe,
                'libelle' => 'Code Promo 2026',
                'maxUtilisations' => 2,
            ])
            ->assertStatus(201);

        $plainCode = (string) $gen->json('codeEnClair');
        $codeId = (int) $gen->json('codeAcces.idCodeAcces');
        $this->assertNotEmpty($plainCode);

        // Le code en clair n'est jamais stocké ni exposé dans GET /api/admin/codes-acces
        $row = CodeAccesCours::findOrFail($codeId);
        $this->assertNotSame($plainCode, $row->codeHash);
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/codes-acces')
            ->assertOk()
            ->assertDontSee($plainCode);

        // Avant saisie : accès bloqué (403)
        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/etudiant/cours/{$this->coursAvecCode->idCours}")
            ->assertStatus(403);

        // Code invalide refusé (422)
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/etudiant/cours/{$this->coursAvecCode->idCours}/code-acces", [
                'code' => 'WRONG-CODE',
            ])
            ->assertStatus(422);

        // Code valide débloque le cours
        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/etudiant/cours/{$this->coursAvecCode->idCours}/code-acces", [
                'code' => $plainCode,
            ])
            ->assertOk();

        $this->actingAs($this->etudiant, 'sanctum')
            ->getJson("/api/etudiant/cours/{$this->coursAvecCode->idCours}")
            ->assertOk();

        // Un étudiant d'un AUTRE groupe ne peut pas débloquer même avec un code généré sur le cours
        $otherStudent = Utilisateur::create([
            'nomUtilisateur' => 'Outsider',
            'prenomUtilisateur' => 'Student',
            'email' => 'outsider@questlearn.test',
            'motDePasse' => 'StudentSecret123!',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ]);
        $globalCode = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/codes-acces', [
                'idCours' => $this->coursAvecCode->idCours,
            ])
            ->assertStatus(201)
            ->json('codeEnClair');

        $this->actingAs($otherStudent, 'sanctum')
            ->postJson("/api/etudiant/cours/{$this->coursAvecCode->idCours}/code-acces", [
                'code' => $globalCode,
            ])
            ->assertStatus(403);
    }

    public function test_expired_and_deactivated_access_codes_are_rejected(): void
    {
        // Code expiré
        $expired = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/codes-acces', [
                'idCours' => $this->coursAvecCode->idCours,
                'dateExpiration' => now()->subDay()->toIso8601String(),
            ])
            ->assertStatus(201)
            ->json('codeEnClair');

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/etudiant/cours/{$this->coursAvecCode->idCours}/code-acces", [
                'code' => $expired,
            ])
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Ce code d\'accès est expiré.']);

        // Code désactivé / révoqué
        $revokedRes = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/admin/codes-acces', [
                'idCours' => $this->coursAvecCode->idCours,
            ])
            ->assertStatus(201);
        $revokedCode = $revokedRes->json('codeEnClair');
        $revokedId = $revokedRes->json('codeAcces.idCodeAcces');

        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/codes-acces/{$revokedId}/desactiver")
            ->assertOk();

        $this->actingAs($this->etudiant, 'sanctum')
            ->postJson("/api/etudiant/cours/{$this->coursAvecCode->idCours}/code-acces", [
                'code' => $revokedCode,
            ])
            ->assertStatus(422);
    }
}
