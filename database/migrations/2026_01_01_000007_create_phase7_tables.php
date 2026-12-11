<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Safe migration for Phase 7: only creates tables if they do not exist
     * (e.g. for SQLite in-memory test environment). Does not alter existing MySQL tables.
     */
    public function up(): void
    {
        // 1. Table utilisation_indice
        if (! Schema::hasTable('utilisation_indice')) {
            Schema::create('utilisation_indice', function (Blueprint $table): void {
                $table->increments('idUtilisation');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idIndice');
                $table->unsignedInteger('idTentative');
                $table->dateTime('dateUtilisation')->useCurrent();

                $table->unique(['idUtilisateur', 'idIndice', 'idTentative'], 'uq_utilisation_unique');
                $table->index('idIndice', 'idx_utilisation_indice');
                $table->index('idTentative', 'idx_utilisation_tentative');
            });
        }

        // 2. Table transaction_etoile
        if (! Schema::hasTable('transaction_etoile')) {
            Schema::create('transaction_etoile', function (Blueprint $table): void {
                $table->increments('idTransaction');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idTentative')->nullable();
                $table->unsignedInteger('nombre');
                $table->enum('typeTransaction', ['GAIN', 'PERTE']);
                $table->string('motif', 250);
                $table->dateTime('dateTransaction')->useCurrent();

                $table->index('idUtilisateur', 'idx_transaction_utilisateur');
                $table->index('idTentative', 'idx_transaction_tentative');
            });
        }

        // 3. Table notification_admin (complétée si manquante)
        if (! Schema::hasTable('notification_admin')) {
            Schema::create('notification_admin', function (Blueprint $table): void {
                $table->increments('idNotification');
                $table->unsignedInteger('idUtilisateurEtudiant');
                $table->unsignedInteger('idDefi');
                $table->unsignedInteger('idUtilisateurAdminDestinataire')->nullable();
                $table->text('message');
                $table->dateTime('dateCreationNotificationAdmin')->useCurrent();
                $table->enum('statutNotificationAdmin', ['NON_LUE', 'LUE', 'TRAITEE'])->default('NON_LUE');

                $table->index('idUtilisateurEtudiant', 'idx_notification_etudiant');
                $table->index('idDefi', 'idx_notification_defi');
                $table->index('idUtilisateurAdminDestinataire', 'idx_notification_admin');
            });
        }

        // 4. Table decision_admin
        if (! Schema::hasTable('decision_admin')) {
            Schema::create('decision_admin', function (Blueprint $table): void {
                $table->increments('idDecision');
                $table->unsignedInteger('idNotification');
                $table->unsignedInteger('idUtilisateurAdmin');
                $table->unsignedInteger('idUtilisateurEtudiant');
                $table->unsignedInteger('idSalle');
                $table->enum('typeDecision', ['NOUVELLE_TENTATIVE', 'DEBLOCAGE']);
                $table->text('justification');
                $table->dateTime('dateDecision')->useCurrent();

                $table->unique('idNotification', 'uq_decision_notification');
                $table->index('idUtilisateurAdmin', 'idx_decision_admin');
                $table->index('idUtilisateurEtudiant', 'idx_decision_etudiant');
                $table->index('idSalle', 'idx_decision_salle');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (app()->environment('testing')) {
            Schema::dropIfExists('decision_admin');
            Schema::dropIfExists('transaction_etoile');
            Schema::dropIfExists('utilisation_indice');
        }
    }
};
