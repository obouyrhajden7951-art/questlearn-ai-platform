<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Safe migration for Phase 10: creates historique_activite if it does not exist.
     * The historique_activite table is NOT in questlearn_ai_final_v3.sql (new table for Phase 10).
     */
    public function up(): void
    {
        if (! Schema::hasTable('historique_activite')) {
            Schema::create('historique_activite', function (Blueprint $table): void {
                $table->increments('idActivite');
                $table->string('typeActivite', 50);           // connexion, lecture_lecon, debut_defi, fin_defi, etc.
                $table->text('descriptionActivite')->nullable(); // description lisible
                $table->dateTime('dateActivite')->useCurrent();
                $table->json('donneesComplementaires')->nullable(); // données contextuelles JSON
                $table->unsignedInteger('idEtudiant')->nullable();
                $table->unsignedInteger('idAdministrateur')->nullable();
                $table->unsignedInteger('idTentative')->nullable();
                $table->unsignedInteger('idSalle')->nullable();

                $table->index('typeActivite', 'idx_activite_type');
                $table->index('dateActivite', 'idx_activite_date');
                $table->index('idEtudiant', 'idx_activite_etudiant');
                $table->index('idAdministrateur', 'idx_activite_admin');
                $table->index('idTentative', 'idx_activite_tentative');
                $table->index('idSalle', 'idx_activite_salle');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('historique_activite');
    }
};
