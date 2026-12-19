<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plusieurs défis par salle de jeu :
 * - supprime l'index unique uq_defi_salle (migration 000005) qui limitait
 *   chaque salle à un seul défi.
 * Objectif : une salle de chapitre contient plusieurs défis de types variés
 * (QCM, ÉNIGME, ...). La complétion d'une salle exige alors la réussite de
 * tous ses défis validés (ProgressionService), ce qui conditionne l'accès
 * au chapitre/classe suivant.
 *
 * Gardée comme les migrations précédentes : sûre sur base importée comme
 * sur SQLite de test. Jamais jouée sur la base principale par les tests.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('defi')) {
            return;
        }

        try {
            Schema::table('defi', function (Blueprint $table): void {
                $table->dropUnique('uq_defi_salle');
            });
        } catch (Throwable) {
            // Index déjà absent (base ancienne ou tests) : rien à faire.
        }
    }

    public function down(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        if (Schema::hasTable('defi')) {
            Schema::table('defi', function (Blueprint $table): void {
                $table->unique('idSalle', 'uq_defi_salle');
            });
        }
    }
};
