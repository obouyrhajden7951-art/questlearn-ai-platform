<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Moteur de récompenses configurables (badges / étoiles) branché sur les
     * événements du jeu, avec attribution idempotente.
     */
    public function up(): void
    {
        if (! Schema::hasTable('regle_recompense')) {
            Schema::create('regle_recompense', function (Blueprint $table): void {
                $table->increments('idRegleRecompense');
                $table->string('codeRegleRecompense', 64)->unique('uq_regle_recompense_code');
                $table->string('nomRegleRecompense', 120);
                // BADGE | ETOILE
                $table->string('typeRecompense', 20);
                $table->string('codeRecompense', 64)->nullable();
                $table->unsignedInteger('montantEtoiles')->nullable();
                // DEFI_REUSSI | SALLE_VALIDEE | CHAPITRE_TERMINE | SCORE_MIN
                $table->string('conditionType', 40);
                $table->unsignedInteger('conditionIdSalle')->nullable();
                $table->unsignedInteger('conditionIdDefi')->nullable();
                $table->unsignedInteger('conditionIdChapitre')->nullable();
                $table->decimal('conditionScoreMin', 5, 2)->nullable();
                $table->boolean('actif')->default(true);
                $table->dateTime('dateCreationRegle')->useCurrent();

                $table->index('conditionType', 'idx_regle_recompense_condition');
            });
        }

        if (! Schema::hasTable('attribution_recompense')) {
            Schema::create('attribution_recompense', function (Blueprint $table): void {
                $table->increments('idAttributionRecompense');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idRegleRecompense');
                $table->string('cleIdempotence', 191)->unique('uq_attribution_recompense_idempotence');
                $table->json('contexteAttribution')->nullable();
                $table->dateTime('dateAttribution')->useCurrent();

                $table->index('idUtilisateur', 'idx_attribution_recompense_utilisateur');
                $table->index('idRegleRecompense', 'idx_attribution_recompense_regle');
            });
        }
    }

    public function down(): void
    {
        if (app()->environment('testing')) {
            Schema::dropIfExists('attribution_recompense');
            Schema::dropIfExists('regle_recompense');
        }
    }
};
