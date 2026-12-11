<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Safe migration for Phase 9: creates tables if they do not exist (e.g. SQLite tests).
     */
    public function up(): void
    {
        // 1. Table test_positionnement
        if (! Schema::hasTable('test_positionnement')) {
            Schema::create('test_positionnement', function (Blueprint $table): void {
                $table->increments('idTest');
                $table->unsignedInteger('idGroupe');
                $table->unsignedInteger('idCours');
                $table->string('titreTestPositionnement', 200);
                $table->text('descriptionTestPositionnement')->nullable();
                $table->unsignedInteger('dureeMinutes');
                $table->dateTime('dateCreationTestPositionnement')->useCurrent();

                $table->index('idGroupe', 'idx_test_groupe');
                $table->index('idCours', 'idx_test_cours');
            });
        }

        // 2. Table question_test
        if (! Schema::hasTable('question_test')) {
            Schema::create('question_test', function (Blueprint $table): void {
                $table->increments('idQuestionTest');
                $table->unsignedInteger('idTest');
                $table->text('enonceQuestionTest');
                $table->enum('typeQuestionTest', ['QCM', 'TEXTE', 'AUTRE']);
                $table->decimal('baremeQuestionTest', 5, 2);

                $table->index('idTest', 'idx_question_test_test');
            });
        }

        // 3. Table option_test
        if (! Schema::hasTable('option_test')) {
            Schema::create('option_test', function (Blueprint $table): void {
                $table->increments('idOptionTest');
                $table->unsignedInteger('idQuestionTest');
                $table->text('texteOptionTest');
                $table->tinyInteger('estCorrecteOptionTest')->default(0);

                $table->index('idQuestionTest', 'idx_option_test_question');
            });
        }

        // 4. Table resultat_positionnement
        if (! Schema::hasTable('resultat_positionnement')) {
            Schema::create('resultat_positionnement', function (Blueprint $table): void {
                $table->increments('idResultat');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idTest');
                $table->decimal('scoreResultatPositionnement', 5, 2);
                $table->enum('niveauEstime', ['DEBUTANT', 'INTERMEDIAIRE', 'AVANCE']);
                $table->dateTime('datePassage')->useCurrent();

                $table->unique(['idUtilisateur', 'idTest'], 'uq_resultat_utilisateur_test');
                $table->index('idTest', 'idx_resultat_test');
            });
        }

        // 5. Table reponse_test
        if (! Schema::hasTable('reponse_test')) {
            Schema::create('reponse_test', function (Blueprint $table): void {
                $table->increments('idReponseTest');
                $table->unsignedInteger('idResultat');
                $table->unsignedInteger('idQuestionTest');
                $table->unsignedInteger('idOptionTest')->nullable();
                $table->text('contenuReponseTest')->nullable();
                $table->tinyInteger('estCorrecteReponseTest')->nullable();

                $table->index('idResultat', 'idx_reponse_test_resultat');
                $table->index('idQuestionTest', 'idx_reponse_test_question');
                $table->index('idOptionTest', 'idx_reponse_test_option');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reponse_test');
        Schema::dropIfExists('resultat_positionnement');
        Schema::dropIfExists('option_test');
        Schema::dropIfExists('question_test');
        Schema::dropIfExists('test_positionnement');
    }
};
