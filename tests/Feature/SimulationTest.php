<?php

namespace Tests\Feature;

use App\Models\{Simulation, Utilisateur};
use App\Services\AI\AIServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SimulationTest extends TestCase
{
    use RefreshDatabase;

    private function fixtures(): \App\Models\Chapitre
    {
        $cours = \App\Models\Cours::create(['idUtilisateurCreateur' => 1, 'titreCours' => 'Cours test', 'descriptionCours' => 'd', 'statutCours' => 'PUBLIE']);
        $chapitre = \App\Models\Chapitre::create(['idCours' => $cours->idCours, 'ordreChapitre' => 1, 'titreChapitre' => 'Binaire', 'descriptionChapitre' => 'd']);
        \App\Models\Lecon::create(['idChapitre' => $chapitre->idChapitre, 'ordreLecon' => 1, 'titreLecon' => 'L', 'contenuLecon' => '43 en binaire, 105, 15 et 200.']);
        $parcours = \App\Models\Parcours::create(['idCours' => $cours->idCours, 'nomParcours' => 'P', 'statutParcours' => 'ACTIF']);
        $groupe = \App\Models\Groupe::create(['nomGroupe' => 'G', 'idCours' => $cours->idCours, 'idParcours' => $parcours->idParcours, 'statutGroupe' => 'ACTIF']);
        \App\Models\AppartenanceGroupe::create(['idUtilisateur' => 2, 'idGroupe' => $groupe->idGroupe, 'dateDebutAppartenanceGroupe' => now(), 'statutAppartenanceGroupe' => 'ACTIF']);

        return $chapitre;
    }

    public function test_pipeline_generation_approbation_et_jeu(): void
    {
        $this->seed(\Database\Seeders\ChatbotDemoSeeder::class);
        $chapitre = $this->fixtures();
        $this->mock(AIServiceInterface::class)->shouldReceive('generateResponse')->andReturn(
            '{"template":"binary_lab","titre":"Labo","description":"d","objectifs":["Convertir"],"bits":8,"targets":[43,105,15,200]}'
        );

        Sanctum::actingAs(Utilisateur::find(1));
        $id = $this->postJson('/api/admin/simulations/generate', ['idChapitre' => $chapitre->idChapitre])
            ->assertCreated()->assertJsonPath('data.status', 'NEEDS_REVIEW')->json('data.id');
        $this->postJson("/api/admin/simulations/{$id}/publish")->assertStatus(422); // pas sans approbation
        $this->postJson("/api/admin/simulations/{$id}/approve")->assertOk();
        $this->postJson("/api/admin/simulations/{$id}/publish")->assertOk();

        Sanctum::actingAs(Utilisateur::find(2));
        $this->getJson("/api/etudiant/simulations/{$id}")->assertOk()->assertJsonPath('data.configuration.bits', 8);
        $att = $this->postJson("/api/etudiant/simulations/{$id}/attempts")->assertCreated()->json('data.idAttempt');
        $this->postJson("/api/etudiant/simulations/attempts/{$att}/complete", ['answers' => ['00101011', '01101001', '00001111', '11001000']])
            ->assertOk()->assertJsonPath('data.score', 10)->assertJsonPath('data.etoilesObtenues', 5);
        $this->assertDatabaseHas('transaction_etoile', ['idUtilisateur' => 2, 'nombre' => 5, 'typeTransaction' => 'GAIN']);
    }

    public function test_cible_hors_plage_est_rejetee(): void
    {
        $this->seed(\Database\Seeders\ChatbotDemoSeeder::class);
        $chapitre = $this->fixtures();
        $this->mock(AIServiceInterface::class)->shouldReceive('generateResponse')->andReturn('{"template":"binary_lab","titre":"x","bits":4,"targets":[1,2,99]}');
        Sanctum::actingAs(Utilisateur::find(1));
        $this->postJson('/api/admin/simulations/generate', ['idChapitre' => $chapitre->idChapitre])->assertJsonPath('data.status', 'FAILED');
        $this->assertSame(1, Simulation::count());
    }

    public function test_etudiant_liste_seulement_les_simulations_publiees(): void
    {
        $this->seed(\Database\Seeders\ChatbotDemoSeeder::class);
        $chapitre = $this->fixtures();
        $base = [
            'idCours' => $chapitre->idCours,
            'idChapitre' => $chapitre->idChapitre,
            'idCreateur' => 1,
            'template_id' => 'binary_lab',
            'configuration' => ['template' => 'binary_lab', 'bits' => 8, 'targets' => [1, 2, 3]],
        ];
        Simulation::create($base + ['titre' => 'Publiée', 'status' => 'PUBLISHED']);
        Simulation::create($base + ['titre' => 'Brouillon', 'status' => 'NEEDS_REVIEW']);

        Sanctum::actingAs(Utilisateur::find(2));
        $this->getJson("/api/etudiant/simulations?idChapitre={$chapitre->idChapitre}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titre', 'Publiée');
    }
}
