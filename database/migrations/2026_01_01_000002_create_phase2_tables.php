<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Safe migration for Phase 2: only creates tables if they do not exist
     * (e.g. for SQLite in-memory test environment). Does not alter existing MySQL tables.
     */
    public function up(): void
    {
        // 1. Cours
        if (! Schema::hasTable('cours')) {
            Schema::create('cours', function (Blueprint $table): void {
                $table->increments('idCours');
                $table->unsignedInteger('idUtilisateurCreateur');
                $table->string('titreCours', 200);
                $table->text('descriptionCours')->nullable();
                $table->dateTime('dateCreationCours')->useCurrent();
                $table->enum('statutCours', ['BROUILLON', 'PUBLIE', 'ARCHIVE'])->default('BROUILLON');
            });
        }

        // 2. Parcours
        if (! Schema::hasTable('parcours')) {
            Schema::create('parcours', function (Blueprint $table): void {
                $table->increments('idParcours');
                $table->unsignedInteger('idCours');
                $table->string('nomParcours', 200);
                $table->text('descriptionParcours')->nullable();
                $table->dateTime('dateCreationParcours')->useCurrent();
                $table->enum('statutParcours', ['BROUILLON', 'ACTIF', 'TERMINE'])->default('BROUILLON');
            });
        }

        // 3. Groupe
        if (! Schema::hasTable('groupe')) {
            Schema::create('groupe', function (Blueprint $table): void {
                $table->increments('idGroupe');
                $table->unsignedInteger('idCours');
                $table->unsignedInteger('idParcours');
                $table->string('nomGroupe', 100);
                $table->text('descriptionGroupe')->nullable();
                $table->dateTime('dateCreationGroupe')->useCurrent();
                $table->enum('statutGroupe', ['ACTIF', 'INACTIF'])->default('ACTIF');
            });
        }

        // 4. Appartenance Groupe
        if (! Schema::hasTable('appartenance_groupe')) {
            Schema::create('appartenance_groupe', function (Blueprint $table): void {
                $table->increments('idAppartenance');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idGroupe');
                $table->dateTime('dateDebutAppartenanceGroupe')->useCurrent();
                $table->dateTime('dateFinAppartenanceGroupe')->nullable();
                $table->enum('statutAppartenanceGroupe', ['ACTIF', 'TERMINE'])->default('ACTIF');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (app()->environment('testing')) {
            Schema::dropIfExists('appartenance_groupe');
            Schema::dropIfExists('groupe');
            Schema::dropIfExists('parcours');
            Schema::dropIfExists('cours');
        }
    }
};
