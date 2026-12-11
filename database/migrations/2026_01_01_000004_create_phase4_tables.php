<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Safe migration for Phase 4: only creates tables if they do not exist
     * (e.g. for SQLite in-memory test environment). Does not alter existing MySQL tables.
     */
    public function up(): void
    {
        // 1. Salle de Jeu
        if (! Schema::hasTable('salle_jeu')) {
            Schema::create('salle_jeu', function (Blueprint $table): void {
                $table->increments('idSalle');
                $table->unsignedInteger('idChapitre')->nullable()->unique('uq_salle_chapitre');
                $table->string('nomSalle', 150);
                $table->text('descriptionSalleJeu')->nullable();
                $table->unsignedInteger('ordreSalleJeu');
                $table->enum('typeSalle', ['NIVEAU', 'TEST_FINAL'])->default('NIVEAU');
                $table->string('cheminImage3d', 500)->nullable();
                $table->string('cheminScene3d', 500)->nullable()->unique('uq_salle_scene3d');
            });
        }

        // 2. Étape Parcours
        if (! Schema::hasTable('etape_parcours')) {
            Schema::create('etape_parcours', function (Blueprint $table): void {
                $table->increments('idEtape');
                $table->unsignedInteger('idParcours');
                $table->unsignedInteger('idSalle');
                $table->unsignedInteger('ordreEtapeParcours');

                $table->unique(['idParcours', 'ordreEtapeParcours'], 'uq_etape_parcours_ordre');
                $table->unique(['idParcours', 'idSalle'], 'uq_etape_parcours_salle');
            });
        }

        // 3. Personnage IA
        if (! Schema::hasTable('personnage_ia')) {
            Schema::create('personnage_ia', function (Blueprint $table): void {
                $table->increments('idPersonnage');
                $table->string('nomPersonnageIA', 100);
                $table->enum('typePersonnage', ['MASCULIN', 'FEMININ']);
                $table->text('descriptionPersonnageIA');
                $table->string('imagePersonnage', 500);
                $table->string('modele3d', 500)->nullable();
                $table->string('animationIdle', 500)->nullable();
                $table->string('animationMarche', 500)->nullable();
            });
        }

        // 4. Choix Personnage
        if (! Schema::hasTable('choix_personnage')) {
            Schema::create('choix_personnage', function (Blueprint $table): void {
                $table->increments('idChoix');
                $table->unsignedInteger('idUtilisateur')->unique('uq_choix_utilisateur');
                $table->unsignedInteger('idPersonnage');
                $table->dateTime('dateChoix')->useCurrent();
            });
        }

        // 5. Progression Étudiant
        if (! Schema::hasTable('progression_etudiant')) {
            Schema::create('progression_etudiant', function (Blueprint $table): void {
                $table->increments('idProgression');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idSalle');
                $table->enum('statutProgressionEtudiant', ['VERROUILLEE', 'DEBLOQUEE', 'EN_COURS', 'TERMINEE'])->default('VERROUILLEE');
                $table->dateTime('dateDeblocage')->nullable();
                $table->dateTime('dateCompletion')->nullable();
                $table->enum('sourceDeblocage', ['AUTOMATIQUE', 'ADMINISTRATEUR'])->default('AUTOMATIQUE');

                $table->unique(['idUtilisateur', 'idSalle'], 'uq_progression_utilisateur_salle');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (app()->environment('testing')) {
            Schema::dropIfExists('progression_etudiant');
            Schema::dropIfExists('choix_personnage');
            Schema::dropIfExists('personnage_ia');
            Schema::dropIfExists('etape_parcours');
            Schema::dropIfExists('salle_jeu');
        }
    }
};
