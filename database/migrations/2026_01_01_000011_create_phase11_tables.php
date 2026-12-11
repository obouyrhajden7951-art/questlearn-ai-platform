<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Phase 11 : Examens finaux et correction assistée par IA.
     */
    public function up(): void
    {
        // 1. Table examen
        if (! Schema::hasTable('examen')) {
            Schema::create('examen', function (Blueprint $table): void {
                $table->increments('idExamen');
                $table->unsignedInteger('idCours');
                $table->unsignedInteger('idGroupe')->nullable();
                $table->unsignedInteger('idAdministrateur');
                $table->string('titreExamen', 200);
                $table->text('descriptionExamen')->nullable();
                $table->unsignedInteger('dureeMinutes')->default(60);
                $table->decimal('baremeTotal', 5, 2)->default(20.00);
                $table->enum('statutExamen', ['BROUILLON', 'PUBLIE', 'DESACTIVE'])->default('BROUILLON');
                $table->dateTime('dateDebut')->nullable();
                $table->dateTime('dateFin')->nullable();
                $table->dateTime('dateCreationExamen')->useCurrent();
                $table->dateTime('dateMiseAJour')->nullable();

                $table->index('idCours', 'idx_examen_cours');
                $table->index('idGroupe', 'idx_examen_groupe');
                $table->index('idAdministrateur', 'idx_examen_admin');
                $table->index('statutExamen', 'idx_examen_statut');
            });
        }

        // 2. Table question_examen
        if (! Schema::hasTable('question_examen')) {
            Schema::create('question_examen', function (Blueprint $table): void {
                $table->increments('idQuestionExamen');
                $table->unsignedInteger('idExamen');
                $table->text('enonceQuestion');
                $table->enum('typeQuestion', ['QCM', 'TEXTE', 'CODE', 'AUTRE'])->default('QCM');
                $table->decimal('baremeQuestion', 5, 2)->default(2.00);
                $table->unsignedInteger('ordreQuestion')->default(1);
                $table->text('criteresCorrection')->nullable();
                $table->text('reponseAttendue')->nullable();

                $table->index('idExamen', 'idx_question_examen_examen');
                $table->index('ordreQuestion', 'idx_question_examen_ordre');
            });
        }

        // 3. Table option_examen (pour QCM)
        if (! Schema::hasTable('option_examen')) {
            Schema::create('option_examen', function (Blueprint $table): void {
                $table->increments('idOptionExamen');
                $table->unsignedInteger('idQuestionExamen');
                $table->text('texteOption');
                $table->tinyInteger('estCorrecte')->default(0);
                $table->unsignedInteger('ordreOption')->default(1);

                $table->index('idQuestionExamen', 'idx_option_examen_question');
            });
        }

        // 4. Table soumission_examen
        if (! Schema::hasTable('soumission_examen')) {
            Schema::create('soumission_examen', function (Blueprint $table): void {
                $table->increments('idSoumission');
                $table->unsignedInteger('idExamen');
                $table->unsignedInteger('idEtudiant');
                $table->dateTime('dateDebut')->useCurrent();
                $table->dateTime('dateSoumission')->nullable();
                $table->enum('statutSoumission', ['EN_COURS', 'SOUMIS', 'EN_CORRECTION', 'CORRIGE', 'VALIDE', 'PUBLIE'])->default('EN_COURS');
                $table->decimal('scoreTotal', 5, 2)->nullable();
                $table->decimal('scoreProposeIA', 5, 2)->nullable();
                $table->text('commentaireEnseignant')->nullable();
                $table->unsignedInteger('idEnseignantValidateur')->nullable();
                $table->dateTime('dateValidation')->nullable();
                $table->dateTime('datePublication')->nullable();

                $table->index('idExamen', 'idx_soumission_examen');
                $table->index('idEtudiant', 'idx_soumission_etudiant');
                $table->index('statutSoumission', 'idx_soumission_statut');
                $table->index('idEnseignantValidateur', 'idx_soumission_validateur');
            });
        }

        // 5. Table reponse_examen
        if (! Schema::hasTable('reponse_examen')) {
            Schema::create('reponse_examen', function (Blueprint $table): void {
                $table->increments('idReponseExamen');
                $table->unsignedInteger('idSoumission');
                $table->unsignedInteger('idQuestionExamen');
                $table->unsignedInteger('idOptionExamen')->nullable();
                $table->text('texteReponse')->nullable();
                $table->decimal('scoreObtenu', 5, 2)->nullable();
                $table->decimal('scoreProposeIA', 5, 2)->nullable();
                $table->text('justificationIA')->nullable();
                $table->enum('statutCorrection', ['EN_ATTENTE', 'PROPOSEE_IA', 'VALIDEE'])->default('EN_ATTENTE');
                $table->text('commentaireEnseignant')->nullable();

                $table->index('idSoumission', 'idx_reponse_examen_soumission');
                $table->index('idQuestionExamen', 'idx_reponse_examen_question');
                $table->index('statutCorrection', 'idx_reponse_examen_statut');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reponse_examen');
        Schema::dropIfExists('soumission_examen');
        Schema::dropIfExists('option_examen');
        Schema::dropIfExists('question_examen');
        Schema::dropIfExists('examen');
    }
};
