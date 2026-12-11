<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Safe migration for Phase 5: only creates tables if they do not exist
     * (e.g. for SQLite in-memory test environment). Does not alter existing MySQL tables.
     */
    public function up(): void
    {
        // 1. Analyse IA
        if (! Schema::hasTable('analyse_ia')) {
            Schema::create('analyse_ia', function (Blueprint $table): void {
                $table->increments('idAnalyse');
                $table->unsignedInteger('idUtilisateurDeclencheur');
                $table->unsignedInteger('idRessource');
                $table->dateTime('dateAnalyse')->useCurrent();
                $table->enum('statutAnalyseIA', ['EN_COURS', 'TERMINEE', 'ECHEC'])->default('EN_COURS');
                $table->longText('resultatAnalyse')->nullable();
                $table->string('versionModele', 100)->nullable();
            });
        }

        // 2. Défi
        if (! Schema::hasTable('defi')) {
            Schema::create('defi', function (Blueprint $table): void {
                $table->increments('idDefi');
                $table->unsignedInteger('idSalle')->unique('uq_defi_salle');
                $table->unsignedInteger('idUtilisateurValidateur')->nullable();
                $table->unsignedInteger('idAnalyse')->nullable();
                $table->string('titreDefi', 200);
                $table->text('consigne');
                $table->enum('typeDefi', [
                    'QCM',
                    'ASSOCIATION',
                    'VIDEO_INTERACTIVE',
                    'GLISSER_DEPOSER',
                    'DEBUG',
                    'ENIGME',
                    'AUTRE',
                ]);
                $table->longText('contenuConfiguration');
                $table->decimal('scoreMinimum', 5, 2)->default(5.00);
                $table->enum('statutValidation', ['A_VALIDER', 'VALIDE', 'REFUSE'])->default('A_VALIDER');
                $table->dateTime('dateGeneration')->useCurrent();
                $table->dateTime('dateValidation')->nullable();
            });
        }

        // 3. Question Défi
        if (! Schema::hasTable('question_defi')) {
            Schema::create('question_defi', function (Blueprint $table): void {
                $table->increments('idQuestion');
                $table->unsignedInteger('idDefi');
                $table->text('enonceQuestionDefi');
                $table->enum('typeQuestionDefi', ['QCM', 'TEXTE', 'ASSOCIATION', 'AUTRE']);
                $table->decimal('baremeQuestionDefi', 5, 2)->default(10.00);
                $table->unsignedInteger('ordreQuestionDefi');

                $table->unique(['idDefi', 'ordreQuestionDefi'], 'uq_question_defi_ordre');
            });
        }

        // 4. Option Réponse
        if (! Schema::hasTable('option_reponse')) {
            Schema::create('option_reponse', function (Blueprint $table): void {
                $table->increments('idOption');
                $table->unsignedInteger('idQuestion');
                $table->text('texteOptionReponse');
                $table->boolean('estCorrecteOptionReponse')->default(false);
            });
        }

        // 5. Indice
        if (! Schema::hasTable('indice')) {
            Schema::create('indice', function (Blueprint $table): void {
                $table->increments('idIndice');
                $table->unsignedInteger('idDefi');
                $table->text('contenuIndice');
                $table->unsignedInteger('ordreIndice');

                $table->unique(['idDefi', 'ordreIndice'], 'uq_indice_defi_ordre');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (app()->environment('testing')) {
            Schema::dropIfExists('indice');
            Schema::dropIfExists('option_reponse');
            Schema::dropIfExists('question_defi');
            Schema::dropIfExists('defi');
            Schema::dropIfExists('analyse_ia');
        }
    }
};
