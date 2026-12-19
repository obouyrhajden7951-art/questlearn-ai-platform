<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Étape 5 : Progression pédagogique par chapitre, évaluations de chapitre,
     * et métadonnées/types étendus pour les défis Escape Game.
     */
    public function up(): void
    {
        if (Schema::hasTable('defi')) {
            $driver = Schema::getConnection()->getDriverName();
            if ($driver === 'mysql') {
                DB::statement("ALTER TABLE defi MODIFY COLUMN typeDefi VARCHAR(40) NOT NULL DEFAULT 'QCM'");
            } else {
                Schema::table('defi', function (Blueprint $table): void {
                    $table->string('typeDefi', 40)->default('QCM')->change();
                });
            }

            Schema::table('defi', function (Blueprint $table): void {
                if (! Schema::hasColumn('defi', 'niveauDifficulte')) {
                    $table->string('niveauDifficulte', 30)->default('INTERMEDIAIRE');
                }
                if (! Schema::hasColumn('defi', 'dureeIndicativeMinutes')) {
                    $table->unsignedInteger('dureeIndicativeMinutes')->default(10);
                }
                if (! Schema::hasColumn('defi', 'explicationPedagogique')) {
                    $table->text('explicationPedagogique')->nullable();
                }
                if (! Schema::hasColumn('defi', 'objectifsLies')) {
                    $table->json('objectifsLies')->nullable();
                }
                if (! Schema::hasColumn('defi', 'versionDefi')) {
                    $table->unsignedInteger('versionDefi')->default(1);
                }
                if (! Schema::hasColumn('defi', 'sourceGeneration')) {
                    $table->string('sourceGeneration', 40)->default('MANUEL');
                }
            });
        }

        if (Schema::hasTable('question_defi')) {
            $driver = Schema::getConnection()->getDriverName();
            if ($driver === 'mysql') {
                DB::statement("ALTER TABLE question_defi MODIFY COLUMN typeQuestionDefi VARCHAR(40) NOT NULL DEFAULT 'QCM'");
            } else {
                Schema::table('question_defi', function (Blueprint $table): void {
                    $table->string('typeQuestionDefi', 40)->default('QCM')->change();
                });
            }

            Schema::table('question_defi', function (Blueprint $table): void {
                if (! Schema::hasColumn('question_defi', 'criteresCorrection')) {
                    $table->json('criteresCorrection')->nullable();
                }
                if (! Schema::hasColumn('question_defi', 'explicationReponse')) {
                    $table->text('explicationReponse')->nullable();
                }
                if (! Schema::hasColumn('question_defi', 'timestampVideoSecondes')) {
                    $table->unsignedInteger('timestampVideoSecondes')->nullable();
                }
                if (! Schema::hasColumn('question_defi', 'langageCode')) {
                    $table->string('langageCode', 40)->nullable();
                }
                if (! Schema::hasColumn('question_defi', 'codeInitial')) {
                    $table->longText('codeInitial')->nullable();
                }
                if (! Schema::hasColumn('question_defi', 'casTests')) {
                    $table->json('casTests')->nullable();
                }
            });
        }

        if (! Schema::hasTable('progression_chapitre')) {
            Schema::create('progression_chapitre', function (Blueprint $table): void {
                $table->increments('idProgressionChapitre');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idChapitre');
                $table->string('statutProgressionChapitre', 30)->default('VERROUILLEE');
                $table->unsignedTinyInteger('pourcentageProgression')->default(0);
                $table->unsignedInteger('leconsTerminees')->default(0);
                $table->boolean('evaluationValidee')->default(false);
                $table->decimal('meilleurScoreEvaluation', 5, 2)->nullable();
                $table->boolean('escapeGameDebloque')->default(false);
                $table->boolean('escapeGameTermine')->default(false);
                $table->string('resultatChapitre', 40)->nullable();
                $table->dateTime('dateDeblocage')->nullable();
                $table->dateTime('dateValidation')->nullable();
                $table->string('sourceDeblocage', 30)->default('AUTOMATIQUE');

                $table->unique(['idUtilisateur', 'idChapitre'], 'uq_progression_chapitre_user');
                $table->index('idChapitre', 'idx_prog_chap_chapitre');
            });
        }

        if (! Schema::hasTable('evaluation_chapitre')) {
            Schema::create('evaluation_chapitre', function (Blueprint $table): void {
                $table->increments('idEvaluationChapitre');
                $table->unsignedInteger('idChapitre')->unique('uq_evaluation_chapitre');
                $table->string('titreEvaluation', 200);
                $table->text('descriptionEvaluation')->nullable();
                $table->decimal('scoreMinimum', 5, 2)->default(5.00);
                $table->unsignedInteger('dureeEstimeeMinutes')->default(10);
                $table->json('questionsJson');
                $table->boolean('estPubliee')->default(true);
                $table->dateTime('dateCreation')->useCurrent();
            });
        }

        if (! Schema::hasTable('resultat_evaluation_chapitre')) {
            Schema::create('resultat_evaluation_chapitre', function (Blueprint $table): void {
                $table->increments('idResultatEvaluation');
                $table->unsignedInteger('idEvaluationChapitre');
                $table->unsignedInteger('idUtilisateur');
                $table->decimal('scoreObtenu', 5, 2)->default(0.00);
                $table->boolean('estReussi')->default(false);
                $table->json('reponsesJson')->nullable();
                $table->json('feedbackJson')->nullable();
                $table->dateTime('dateSoumission')->useCurrent();

                $table->index(['idEvaluationChapitre', 'idUtilisateur'], 'idx_resultat_eval_user');
            });
        }
    }

    public function down(): void
    {
        if (app()->environment('testing')) {
            Schema::dropIfExists('resultat_evaluation_chapitre');
            Schema::dropIfExists('evaluation_chapitre');
            Schema::dropIfExists('progression_chapitre');
        }
    }
};
