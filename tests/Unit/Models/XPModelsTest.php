<?php

namespace Tests\Unit\Models;

use App\Models\Parcours;
use App\Models\ProgressionEtudiant;
use App\Models\RegleXP;
use App\Models\Tentative;
use App\Models\TransactionXP;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class XPModelsTest extends TestCase
{
    public function test_transaction_xp_declare_ses_champs_et_relations(): void
    {
        $transaction = new TransactionXP();

        $this->assertSame('transaction_xp', $transaction->getTable());
        $this->assertSame('idTransactionXP', $transaction->getKeyName());
        $this->assertFalse($transaction->usesTimestamps());
        $this->assertContains('cleIdempotence', $transaction->getFillable());
        $this->assertSame('integer', $transaction->getCasts()['montantXP']);

        $this->assertInstanceOf(BelongsTo::class, $transaction->utilisateur());
        $this->assertInstanceOf(Utilisateur::class, $transaction->utilisateur()->getRelated());
        $this->assertInstanceOf(BelongsTo::class, $transaction->regle());
        $this->assertInstanceOf(RegleXP::class, $transaction->regle()->getRelated());
        $this->assertInstanceOf(BelongsTo::class, $transaction->tentative());
        $this->assertInstanceOf(Tentative::class, $transaction->tentative()->getRelated());
        $this->assertInstanceOf(BelongsTo::class, $transaction->progression());
        $this->assertInstanceOf(ProgressionEtudiant::class, $transaction->progression()->getRelated());
        $this->assertInstanceOf(BelongsTo::class, $transaction->parcours());
        $this->assertInstanceOf(Parcours::class, $transaction->parcours()->getRelated());
    }

    public function test_regle_xp_declare_sa_cle_ses_dates_et_ses_transactions(): void
    {
        $regle = new RegleXP();

        $this->assertSame('regle_xp', $regle->getTable());
        $this->assertSame('idRegleXP', $regle->getKeyName());
        $this->assertSame('dateCreationRegleXP', $regle->getCreatedAtColumn());
        $this->assertSame('dateMiseAJourRegleXP', $regle->getUpdatedAtColumn());
        $this->assertSame('boolean', $regle->getCasts()['actif']);
        $this->assertInstanceOf(HasMany::class, $regle->transactions());
        $this->assertInstanceOf(TransactionXP::class, $regle->transactions()->getRelated());
    }
}
