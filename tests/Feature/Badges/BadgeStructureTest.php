<?php

namespace Tests\Feature\Badges;

use App\Models\Badge;
use App\Models\ObtentionBadge;
use App\Models\Utilisateur;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\CreatesPhase4Fixtures;
use Tests\TestCase;

class BadgeStructureTest extends TestCase
{
    use RefreshDatabase;
    use CreatesPhase4Fixtures;

    public function test_un_badge_est_persistable_avec_ses_dates_et_son_etat_castes(): void
    {
        $badge = $this->creerBadge();

        $this->assertDatabaseCount('badge', 1);
        $this->assertStringStartsWith('PREMIER_DEFI_', $badge->codeBadge);
        $this->assertTrue($badge->actif);
        $this->assertNotNull($badge->dateCreationBadge);
        $this->assertNotNull($badge->dateMiseAJourBadge);
        $this->assertSame('idBadge', $badge->getKeyName());
    }

    public function test_une_obtention_est_persistable_avec_date_et_contexte_json(): void
    {
        $etudiant = $this->phase4User();
        $badge = $this->creerBadge();
        $date = Carbon::parse('2026-11-29 10:30:00');
        $obtention = ObtentionBadge::create([
            'idUtilisateur' => $etudiant->idUtilisateur,
            'idBadge' => $badge->idBadge,
            'dateObtention' => $date,
            'contexteObtention' => ['source' => 'test-fixture', 'attempt_id' => 14],
        ]);

        $this->assertDatabaseCount('obtention_badge', 1);
        $this->assertSame($date->toDateTimeString(), $obtention->fresh()->dateObtention->toDateTimeString());
        $this->assertSame(['source' => 'test-fixture', 'attempt_id' => 14], $obtention->fresh()->contexteObtention);
    }

    public function test_relations_badge_et_utilisateur_retournent_les_bons_modeles(): void
    {
        $etudiant = $this->phase4User();
        $badge = $this->creerBadge();
        $obtention = ObtentionBadge::create([
            'idUtilisateur' => $etudiant->idUtilisateur,
            'idBadge' => $badge->idBadge,
            'dateObtention' => now(),
        ]);

        $this->assertInstanceOf(ObtentionBadge::class, $badge->obtentions()->first());
        $this->assertSame($badge->idBadge, $obtention->badge->idBadge);
        $this->assertSame($etudiant->idUtilisateur, $obtention->utilisateur->idUtilisateur);
        $this->assertSame(Badge::class, get_class($obtention->badge()->getRelated()));
        $this->assertSame(Utilisateur::class, get_class($obtention->utilisateur()->getRelated()));
    }

    public function test_le_code_badge_est_unique(): void
    {
        $badge = $this->creerBadge();

        $this->expectException(QueryException::class);
        $this->creerBadge(['codeBadge' => $badge->codeBadge]);
    }

    public function test_un_etudiant_ne_peut_obtenir_deux_fois_le_meme_badge(): void
    {
        $etudiant = $this->phase4User();
        $badge = $this->creerBadge();
        $this->creerObtention($etudiant, $badge);

        $this->expectException(QueryException::class);
        $this->creerObtention($etudiant, $badge);
    }

    public function test_la_cle_etrangere_etudiant_est_appliquee(): void
    {
        $this->expectException(QueryException::class);
        ObtentionBadge::create([
            'idUtilisateur' => 999999,
            'idBadge' => $this->creerBadge()->idBadge,
            'dateObtention' => now(),
        ]);
    }

    public function test_la_cle_etrangere_badge_est_appliquee(): void
    {
        $etudiant = $this->phase4User();

        $this->expectException(QueryException::class);
        ObtentionBadge::create([
            'idUtilisateur' => $etudiant->idUtilisateur,
            'idBadge' => 999999,
            'dateObtention' => now(),
        ]);
    }

    public function test_contexte_obtention_peut_rester_nul(): void
    {
        $obtention = $this->creerObtention($this->phase4User(), $this->creerBadge());

        $this->assertNull($obtention->fresh()->contexteObtention);
        $this->assertDatabaseCount('obtention_badge', 1);
    }

    private function creerBadge(array $overrides = []): Badge
    {
        static $counter = 0;
        $counter++;

        return Badge::create(array_merge([
            'codeBadge' => 'PREMIER_DEFI_' . $counter,
            'nomBadge' => 'Premier défi',
            'descriptionBadge' => 'Première réussite d’un défi validé.',
            'actif' => true,
        ], $overrides));
    }

    private function creerObtention(Utilisateur $etudiant, Badge $badge): ObtentionBadge
    {
        return ObtentionBadge::create([
            'idUtilisateur' => $etudiant->idUtilisateur,
            'idBadge' => $badge->idBadge,
            'dateObtention' => now(),
        ]);
    }
}
