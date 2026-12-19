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
        $id = $this->postJson('/api/admin/simulations/generate', ['idChapitre' => $chapitre->idChapitre, 'template' => 'binary_lab'])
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
        $this->postJson('/api/admin/simulations/generate', ['idChapitre' => $chapitre->idChapitre, 'template' => 'binary_lab'])->assertJsonPath('data.status', 'FAILED');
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

    public function test_jeu_association_genere_par_l_ia_et_remplacement_du_jeu_publie(): void
    {
        $this->seed(\Database\Seeders\ChatbotDemoSeeder::class);
        $chapitre = $this->fixtures();
        $this->mock(AIServiceInterface::class)->shouldReceive('generateResponse')->andReturn(json_encode([
            'titre' => 'Tri', 'description' => 'd', 'objectifs' => ['Classer'],
            'categories' => ['Bit', 'Octet'],
            'cards' => [
                ['text' => 'zéro ou un', 'category' => 0], ['text' => 'valeur 0/1', 'category' => 'Bit'],
                ['text' => 'huit bits', 'category' => 1], ['text' => 'groupe de 8', 'category' => 1],
            ],
        ]));

        Sanctum::actingAs(Utilisateur::find(1));
        $this->getJson('/api/admin/simulations/templates')->assertOk()->assertJsonCount(4, 'data');
        $ids = [];
        foreach ([1, 2] as $n) {
            $ids[$n] = $this->postJson('/api/admin/simulations/generate', ['idChapitre' => $chapitre->idChapitre, 'template' => 'match_concepts'])
                ->assertCreated()->assertJsonPath('data.status', 'NEEDS_REVIEW')->json('data.id');
            $this->postJson("/api/admin/simulations/{$ids[$n]}/approve")->assertOk();
            $this->postJson("/api/admin/simulations/{$ids[$n]}/publish")->assertOk();
        }
        $this->assertSame('APPROVED', Simulation::find($ids[1])->status); // un seul jeu publié par chapitre

        Sanctum::actingAs(Utilisateur::find(2));
        $view = $this->getJson("/api/etudiant/simulations/{$ids[2]}")->assertOk()->json('data.configuration');
        $this->assertSame(['Bit', 'Octet'], $view['categories']);
        $this->assertCount(4, $view['cards']);
        $this->assertArrayNotHasKey('category', $view['cards'][0]); // la bonne boîte n'est jamais envoyée
        $att = $this->postJson("/api/etudiant/simulations/{$ids[2]}/attempts")->json('data.idAttempt');
        // Cartes d'identifiant 0..3 : boîtes attendues 0, 0, 1, 1 ; une erreur sur la dernière.
        $this->postJson("/api/etudiant/simulations/attempts/{$att}/complete", ['answers' => [0, 0, 1, 0]])
            ->assertOk()->assertJsonPath('data.score', 7.5)->assertJsonPath('data.etoilesObtenues', 3);
    }

    public function test_simulation_formule_loi_d_ohm_de_la_generation_aux_etoiles(): void
    {
        $this->seed(\Database\Seeders\ChatbotDemoSeeder::class);
        $chapitre = $this->fixtures();
        \App\Models\Lecon::first()->update(['contenuLecon' => 'Loi d\'Ohm : I = V / R.']);
        $this->mock(AIServiceInterface::class)->shouldReceive('generateResponse')->andReturn(json_encode([
            'titre' => 'Labo Ohm', 'description' => 'd', 'objectifs' => ['Appliquer I = V/R'],
            'variables' => [
                ['name' => 'V', 'label' => 'Tension', 'unit' => 'V', 'min' => 0, 'max' => 24, 'step' => 1, 'default' => 12],
                ['name' => 'R', 'label' => 'Résistance', 'unit' => 'Ω', 'min' => 1, 'max' => 20, 'step' => 1, 'default' => 6],
            ],
            'output' => ['label' => 'Courant', 'unit' => 'A', 'formula' => 'V / R'],
            'challenges' => [
                ['prompt' => 'a', 'adjust' => 'V', 'fixed' => ['R' => 6], 'target' => 2],
                ['prompt' => 'b', 'adjust' => 'R', 'fixed' => ['V' => 12], 'target' => 3],
                ['prompt' => 'c', 'adjust' => 'V', 'fixed' => ['R' => 10], 'target' => 1.5],
            ],
        ]));

        Sanctum::actingAs(Utilisateur::find(1));
        $id = $this->postJson('/api/admin/simulations/generate', ['idChapitre' => $chapitre->idChapitre, 'template' => 'formula_lab'])
            ->assertCreated()->assertJsonPath('data.status', 'NEEDS_REVIEW')->assertJsonPath('data.configuration.challenges.0.solution', 12)->json('data.id');
        $this->postJson("/api/admin/simulations/{$id}/approve")->assertOk();
        $this->postJson("/api/admin/simulations/{$id}/publish")->assertOk();

        Sanctum::actingAs(Utilisateur::find(2));
        $view = $this->getJson("/api/etudiant/simulations/{$id}")->assertOk()->json('data.configuration');
        $this->assertArrayNotHasKey('solution', $view['challenges'][0]);
        $att = $this->postJson("/api/etudiant/simulations/{$id}/attempts")->json('data.idAttempt');
        $this->postJson("/api/etudiant/simulations/attempts/{$att}/complete", ['answers' => ['12', '4', '15']])
            ->assertOk()->assertJsonPath('data.score', 10)->assertJsonPath('data.etoilesObtenues', 5);
    }

    public function test_jeu_d_association_saisi_par_l_admin_devient_le_defi_3_de_la_salle(): void
    {
        $this->seed(\Database\Seeders\ChatbotDemoSeeder::class);
        $chapitre = $this->fixtures();
        $salle = \App\Models\SalleJeu::create(['idChapitre' => $chapitre->idChapitre, 'nomSalle' => 'Salle A', 'ordreSalleJeu' => 1, 'typeSalle' => 'NIVEAU']);
        $chapitre2 = \App\Models\Chapitre::create(['idCours' => $chapitre->idCours, 'ordreChapitre' => 2, 'titreChapitre' => 'Chapitre 2', 'descriptionChapitre' => 'd']);
        $autre = \App\Models\SalleJeu::create(['idChapitre' => $chapitre2->idChapitre, 'nomSalle' => 'Salle B', 'ordreSalleJeu' => 2, 'typeSalle' => 'NIVEAU']);
        $config = [
            'categories' => ['Hardware', 'Software'],
            'cards' => [
                ['text' => 'Processeur', 'category' => 0], ['text' => 'Mémoire RAM', 'category' => 0],
                ['text' => 'Système d’exploitation', 'category' => 1], ['text' => 'Navigateur', 'category' => 1],
            ],
        ];
        $payload = ['idChapitre' => $chapitre->idChapitre, 'idSalle' => $salle->idSalle, 'template' => 'match_concepts',
            'titre' => 'Hardware ou software', 'publish' => true, 'configuration' => $config];

        Sanctum::actingAs(Utilisateur::find(1));
        $this->getJson('/api/admin/simulations/chapitres')->assertOk()->assertJsonCount(1, 'data.0.salles');
        $id = $this->postJson('/api/admin/simulations', $payload)->assertCreated()->assertJsonPath('data.status', 'PUBLISHED')->json('data.id');
        // Refusés : une seule boîte, boîte sans assez de cartes, cartes en double, salle d'un autre chapitre ou inconnue, type non manuel.
        $bad = fn (array $c) => $this->postJson('/api/admin/simulations', ['configuration' => $c] + $payload)->assertStatus(422);
        $bad(['categories' => ['Seul']] + $config);
        $bad(['cards' => array_slice($config['cards'], 0, 3)] + $config);
        $bad(['cards' => [$config['cards'][0], $config['cards'][0], $config['cards'][2], $config['cards'][3]]] + $config);
        $this->postJson('/api/admin/simulations', ['idSalle' => 99999] + $payload)->assertStatus(422);
        $this->postJson('/api/admin/simulations', ['idSalle' => $autre->idSalle] + $payload)->assertStatus(422);
        $this->postJson('/api/admin/simulations', ['template' => 'binary_lab'] + $payload)->assertStatus(422);

        // Un jeu dans la salle B (autre chapitre) ne remplace pas celui de la salle A.
        $idB = $this->postJson('/api/admin/simulations', ['idChapitre' => $chapitre2->idChapitre, 'idSalle' => $autre->idSalle, 'titre' => 'B'] + $payload)->assertCreated()->json('data.id');
        $this->assertSame('PUBLISHED', Simulation::find($id)->status);

        // Modification : le jeu reste publié.
        $config['cards'][3]['text'] = 'Navigateur web';
        $this->putJson("/api/admin/simulations/{$id}", ['titre' => 'Version 2', 'configuration' => $config])
            ->assertOk()->assertJsonPath('data.status', 'PUBLISHED')->assertJsonPath('data.titre', 'Version 2');
        $this->getJson("/api/admin/simulations?idSalle={$salle->idSalle}")->assertOk()->assertJsonCount(1, 'data');

        Sanctum::actingAs(Utilisateur::find(2));
        $list = $this->getJson('/api/etudiant/simulations')->assertOk()->json('data');
        $this->assertEqualsCanonicalizing([$id, $idB], array_column($list, 'id'));
        $this->assertSame($salle->idSalle, collect($list)->firstWhere('id', $id)['idSalle']);
        $att = $this->postJson("/api/etudiant/simulations/{$id}/attempts")->json('data.idAttempt');
        $this->postJson("/api/etudiant/simulations/attempts/{$att}/complete", ['answers' => [0, 0, 1, 1]])
            ->assertOk()->assertJsonPath('data.score', 10)->assertJsonPath('data.etoilesObtenues', 5)->assertJsonPath('data.details', [true, true, true, true]);
    }

    public function test_cyber_typing_saisi_par_l_admin_jouable_et_corrige(): void
    {
        $this->seed(\Database\Seeders\ChatbotDemoSeeder::class);
        $chapitre = $this->fixtures();
        $words = ['short' => ['int', 'for', 'auto', 'char', 'bool'], 'medium' => ['class', 'float', 'while', 'return', 'string'], 'long' => ['template', 'namespace', 'nullptr', 'virtual', 'iostream']];
        $payload = ['idChapitre' => $chapitre->idChapitre, 'template' => 'cyber_typing', 'titre' => 'Frappe', 'publish' => true, 'configuration' => ['words' => $words, 'waves' => 2]];

        Sanctum::actingAs(Utilisateur::find(1));
        $this->postJson('/api/admin/simulations', ['configuration' => ['words' => ['short' => ['a'], 'medium' => [], 'long' => []]]] + $payload)->assertStatus(422);
        $this->postJson('/api/admin/simulations', ['configuration' => ['words' => $words, 'waves' => 9]] + $payload)->assertStatus(422);
        $id = $this->postJson('/api/admin/simulations', $payload)->assertCreated()->json('data.id');

        Sanctum::actingAs(Utilisateur::find(2));
        $view = $this->getJson("/api/etudiant/simulations/{$id}")->assertOk()->json('data.configuration');
        $this->assertSame(2, $view['waves']);
        $att = $this->postJson("/api/etudiant/simulations/{$id}/attempts")->json('data.idAttempt');
        // 2 vagues = 7 + 9 = 16 ennemis. Mauvais nombre de réponses : refusé.
        $this->postJson("/api/etudiant/simulations/attempts/{$att}/complete", ['answers' => ['int']])->assertStatus(422);
        $answers = array_merge(array_fill(0, 12, 'int'), ['inconnu', 'INT', null, '']);
        $this->postJson("/api/etudiant/simulations/attempts/{$att}/complete", ['answers' => $answers])
            ->assertOk()->assertJsonPath('data.score', 8.13)->assertJsonPath('data.etoilesObtenues', 4);
    }
}
