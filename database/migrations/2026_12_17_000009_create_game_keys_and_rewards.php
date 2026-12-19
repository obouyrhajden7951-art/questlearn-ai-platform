<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Système de clés de jeu :
     * - catalogue de clés avec condition d'obtention configurable ;
     * - obtentions idempotentes ;
     * - consommations idempotentes pour déverrouiller une salle ou un défi.
     */
    public function up(): void
    {
        if (! Schema::hasTable('cle_jeu')) {
            Schema::create('cle_jeu', function (Blueprint $table): void {
                $table->increments('idCle');
                $table->string('codeCle', 64)->unique('uq_cle_jeu_code');
                $table->string('nomCle', 120);
                $table->text('descriptionCle')->nullable();
                $table->string('iconeCle', 255)->nullable();
                // MANUELLE | SALLE_VALIDEE | DEFI_REUSSI | CHAPITRE_TERMINE | SCORE_MIN
                $table->string('conditionType', 40)->default('MANUELLE');
                $table->unsignedInteger('conditionIdSalle')->nullable();
                $table->unsignedInteger('conditionIdDefi')->nullable();
                $table->unsignedInteger('conditionIdChapitre')->nullable();
                $table->decimal('conditionScoreMin', 5, 2)->nullable();
                $table->boolean('actif')->default(true);
                $table->dateTime('dateCreationCle')->useCurrent();

                $table->index('conditionType', 'idx_cle_jeu_condition');
            });
        }

        if (! Schema::hasTable('obtention_cle')) {
            Schema::create('obtention_cle', function (Blueprint $table): void {
                $table->increments('idObtention');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idCle');
                $table->string('cleIdempotence', 191)->unique('uq_obtention_cle_idempotence');
                $table->json('contexteObtention')->nullable();
                $table->dateTime('dateObtention')->useCurrent();

                $table->index(['idUtilisateur', 'idCle'], 'idx_obtention_cle_utilisateur');
                $table->index('idCle', 'idx_obtention_cle_cle');
            });
        }

        if (! Schema::hasTable('consommation_cle')) {
            Schema::create('consommation_cle', function (Blueprint $table): void {
                $table->increments('idConsommation');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idCle');
                $table->string('cibleType', 30);
                $table->unsignedInteger('cibleId');
                $table->string('cleIdempotence', 191)->unique('uq_consommation_cle_idempotence');
                $table->dateTime('dateConsommation')->useCurrent();

                $table->unique(['idUtilisateur', 'idCle', 'cibleType', 'cibleId'], 'uq_consommation_cle_cible');
                $table->index('idUtilisateur', 'idx_consommation_cle_utilisateur');
            });
        }

        if (Schema::hasTable('salle_jeu') && ! Schema::hasColumn('salle_jeu', 'cleRequiseCode')) {
            Schema::table('salle_jeu', function (Blueprint $table): void {
                $table->string('cleRequiseCode', 64)->nullable();
            });
        }

        if (Schema::hasTable('defi') && ! Schema::hasColumn('defi', 'cleRequiseCode')) {
            Schema::table('defi', function (Blueprint $table): void {
                $table->string('cleRequiseCode', 64)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (app()->environment('testing')) {
            Schema::dropIfExists('consommation_cle');
            Schema::dropIfExists('obtention_cle');
            Schema::dropIfExists('cle_jeu');
        }
    }
};
