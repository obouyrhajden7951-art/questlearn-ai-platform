<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mode collaboratif facultatif : équipes par défi, membres, contributions
     * individuelles conservées et résultat collectif agrégé.
     */
    public function up(): void
    {
        if (! Schema::hasTable('equipe_defi')) {
            Schema::create('equipe_defi', function (Blueprint $table): void {
                $table->increments('idEquipe');
                $table->unsignedInteger('idDefi');
                $table->string('nomEquipe', 120);
                $table->string('codeInvitation', 12)->unique('uq_equipe_defi_code');
                $table->unsignedInteger('idCreateur');
                $table->enum('statutEquipe', ['ACTIVE', 'TERMINEE', 'ANNULEE'])->default('ACTIVE');
                $table->unsignedTinyInteger('tailleMax')->default(4);
                $table->dateTime('dateCreationEquipe')->useCurrent();

                $table->index('idDefi', 'idx_equipe_defi_defi');
                $table->index('idCreateur', 'idx_equipe_defi_createur');
            });
        }

        if (! Schema::hasTable('membre_equipe')) {
            Schema::create('membre_equipe', function (Blueprint $table): void {
                $table->increments('idMembre');
                $table->unsignedInteger('idEquipe');
                $table->unsignedInteger('idUtilisateur');
                $table->enum('roleMembre', ['CHEF', 'MEMBRE'])->default('MEMBRE');
                $table->dateTime('dateAdhesion')->useCurrent();

                $table->unique(['idEquipe', 'idUtilisateur'], 'uq_membre_equipe_utilisateur');
                $table->index('idUtilisateur', 'idx_membre_equipe_utilisateur');
            });
        }

        if (! Schema::hasTable('contribution_equipe')) {
            Schema::create('contribution_equipe', function (Blueprint $table): void {
                $table->increments('idContribution');
                $table->unsignedInteger('idEquipe');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idQuestion')->nullable();
                $table->unsignedInteger('idTentative')->nullable();
                $table->text('contenuContribution')->nullable();
                $table->decimal('pointsObtenus', 5, 2)->nullable();
                $table->dateTime('dateContribution')->useCurrent();

                $table->index('idEquipe', 'idx_contribution_equipe_equipe');
                $table->index('idUtilisateur', 'idx_contribution_equipe_utilisateur');
            });
        }

        if (! Schema::hasTable('resultat_equipe')) {
            Schema::create('resultat_equipe', function (Blueprint $table): void {
                $table->increments('idResultatEquipe');
                $table->unsignedInteger('idEquipe')->unique('uq_resultat_equipe');
                $table->decimal('scoreEquipe', 5, 2)->default(0);
                $table->enum('statutResultatEquipe', ['EN_COURS', 'VALIDEE', 'ECHOUEE'])->default('EN_COURS');
                $table->json('detailsJson')->nullable();
                $table->dateTime('dateCalcul')->useCurrent();
            });
        }

        if (Schema::hasTable('tentative') && ! Schema::hasColumn('tentative', 'idEquipe')) {
            Schema::table('tentative', function (Blueprint $table): void {
                $table->unsignedInteger('idEquipe')->nullable();
                $table->index('idEquipe', 'idx_tentative_equipe');
            });
        }
    }

    public function down(): void
    {
        if (app()->environment('testing')) {
            Schema::dropIfExists('resultat_equipe');
            Schema::dropIfExists('contribution_equipe');
            Schema::dropIfExists('membre_equipe');
            Schema::dropIfExists('equipe_defi');
        }
    }
};
