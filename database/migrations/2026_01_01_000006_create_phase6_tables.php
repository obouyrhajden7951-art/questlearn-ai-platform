<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Safe migration for Phase 6: only creates tables if they do not exist
     * (e.g. for SQLite in-memory test environment). Does not alter existing MySQL tables.
     */
    public function up(): void
    {
        // 1. Table tentative
        if (! Schema::hasTable('tentative')) {
            Schema::create('tentative', function (Blueprint $table): void {
                $table->increments('idTentative');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idDefi');
                $table->dateTime('dateDebutTentative')->useCurrent();
                $table->dateTime('dateFinTentative')->nullable();
                $table->decimal('pointsTotal', 5, 2)->default(0.00);
                $table->unsignedInteger('nbEssais')->default(0);
                $table->decimal('scoreTentative', 5, 2)->default(0.00);
                $table->enum('statutTentative', ['EN_COURS', 'REUSSIE', 'ECHOUEE'])->default('EN_COURS');

                $table->index('idUtilisateur', 'idx_tentative_utilisateur');
                $table->index('idDefi', 'idx_tentative_defi');
            });
        }

        // 2. Table reponse_etudiant
        if (! Schema::hasTable('reponse_etudiant')) {
            Schema::create('reponse_etudiant', function (Blueprint $table): void {
                $table->increments('idReponse');
                $table->unsignedInteger('idTentative');
                $table->unsignedInteger('idQuestion');
                $table->unsignedInteger('idOption')->nullable();
                $table->longText('contenuReponseEtudiant');
                $table->boolean('estCorrecteReponseEtudiant')->default(false);
                $table->unsignedTinyInteger('numeroEssai')->default(1);
                $table->decimal('pointsObtenus', 5, 2)->default(0.00);
                $table->dateTime('dateReponse')->useCurrent();

                $table->index('idTentative', 'idx_reponse_tentative');
                $table->index('idQuestion', 'idx_reponse_question');
                $table->index('idOption', 'idx_reponse_option');
            });
        }

        // 3. Table notification_admin
        if (! Schema::hasTable('notification_admin')) {
            Schema::create('notification_admin', function (Blueprint $table): void {
                $table->increments('idNotification');
                $table->unsignedInteger('idUtilisateurEtudiant');
                $table->unsignedInteger('idDefi');
                $table->unsignedInteger('idUtilisateurAdminDestinataire')->nullable();
                $table->text('message');
                $table->dateTime('dateCreationNotificationAdmin')->useCurrent();
                $table->enum('statutNotificationAdmin', ['NON_LUE', 'LUE', 'TRAITEE'])->default('NON_LUE');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (app()->environment('testing')) {
            Schema::dropIfExists('notification_admin');
            Schema::dropIfExists('reponse_etudiant');
            Schema::dropIfExists('tentative');
        }
    }
};
