<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cours')) {
            Schema::table('cours', function (Blueprint $table): void {
                if (! Schema::hasColumn('cours', 'accesParCodeRequis')) {
                    $table->boolean('accesParCodeRequis')->default(false)->after('statutCours');
                }
                if (! Schema::hasColumn('cours', 'categorie')) {
                    $table->string('categorie', 100)->nullable()->after('accesParCodeRequis');
                }
                if (! Schema::hasColumn('cours', 'niveauDifficulte')) {
                    $table->string('niveauDifficulte', 30)->nullable()->after('categorie');
                }
                if (! Schema::hasColumn('cours', 'dureeEstimeeHeures')) {
                    $table->unsignedInteger('dureeEstimeeHeures')->nullable()->after('niveauDifficulte');
                }
                if (! Schema::hasColumn('cours', 'objectifsResume')) {
                    $table->json('objectifsResume')->nullable()->after('dureeEstimeeHeures');
                }
            });
        }

        if (! Schema::hasTable('code_acces_cours')) {
            Schema::create('code_acces_cours', function (Blueprint $table): void {
                $table->increments('idCodeAcces');
                $table->unsignedInteger('idCours');
                $table->unsignedInteger('idGroupe')->nullable();
                $table->string('codeHash', 255);
                $table->string('prefixeCode', 32);
                $table->string('libelle', 150)->nullable();
                $table->boolean('estActif')->default(true);
                $table->dateTime('dateExpiration')->nullable();
                $table->unsignedInteger('maxUtilisations')->nullable();
                $table->unsignedInteger('nbUtilisations')->default(0);
                $table->unsignedInteger('creePar');
                $table->dateTime('dateCreation')->useCurrent();
                $table->dateTime('dateModification')->nullable();

                $table->index(['idCours', 'estActif'], 'idx_code_acces_cours_actif');
                $table->index('idGroupe', 'idx_code_acces_groupe');
            });
        }

        if (! Schema::hasTable('utilisation_code_acces')) {
            Schema::create('utilisation_code_acces', function (Blueprint $table): void {
                $table->increments('idUtilisationCode');
                $table->unsignedInteger('idCodeAcces');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idCours');
                $table->unsignedInteger('idGroupe')->nullable();
                $table->dateTime('dateUtilisation')->useCurrent();
                $table->string('ipAdresse', 45)->nullable();

                $table->unique(['idCodeAcces', 'idUtilisateur'], 'uq_utilisation_code_user');
                $table->index(['idUtilisateur', 'idCours'], 'idx_utilisation_user_cours');
            });
        }
    }

    public function down(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        Schema::dropIfExists('utilisation_code_acces');
        Schema::dropIfExists('code_acces_cours');
    }
};
