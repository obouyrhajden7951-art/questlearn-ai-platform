<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Safe migration for Phase 3: only creates tables if they do not exist
     * (e.g. for SQLite in-memory test environment). Does not alter existing MySQL tables.
     */
    public function up(): void
    {
        // 1. Chapitre
        if (! Schema::hasTable('chapitre')) {
            Schema::create('chapitre', function (Blueprint $table): void {
                $table->increments('idChapitre');
                $table->unsignedInteger('idCours');
                $table->string('titreChapitre', 200);
                $table->text('descriptionChapitre')->nullable();
                $table->unsignedInteger('ordreChapitre');

                $table->unique(['idCours', 'ordreChapitre'], 'uq_chapitre_cours_ordre');
            });
        }

        // 2. Leçon
        if (! Schema::hasTable('lecon')) {
            Schema::create('lecon', function (Blueprint $table): void {
                $table->increments('idLecon');
                $table->unsignedInteger('idChapitre');
                $table->string('titreLecon', 200);
                $table->longText('contenuLecon')->nullable();
                $table->unsignedInteger('ordreLecon');

                $table->unique(['idChapitre', 'ordreLecon'], 'uq_lecon_chapitre_ordre');
            });
        }

        // 3. Ressource
        if (! Schema::hasTable('ressource')) {
            Schema::create('ressource', function (Blueprint $table): void {
                $table->increments('idRessource');
                $table->unsignedInteger('idLecon');
                $table->string('titreRessource', 200);
                $table->enum('typeRessource', ['PDF', 'VIDEO', 'IMAGE', 'SCHEMA', 'AUTRE']);
                $table->string('cheminFichier', 500);
                $table->text('descriptionRessource')->nullable();
                $table->dateTime('dateAjout')->useCurrent();
            });
        }

        // 4. Objectif Pédagogique
        if (! Schema::hasTable('objectif_pedagogique')) {
            Schema::create('objectif_pedagogique', function (Blueprint $table): void {
                $table->increments('idObjectif');
                $table->unsignedInteger('idChapitre');
                $table->string('libelle', 250);
                $table->text('descriptionObjectifPedagogique')->nullable();
            });
        }

        // 5. Transcription
        if (! Schema::hasTable('transcription')) {
            Schema::create('transcription', function (Blueprint $table): void {
                $table->increments('idTranscription');
                $table->unsignedInteger('idRessource')->unique('uq_transcription_ressource');
                $table->longText('texte');
                $table->string('langue', 30)->nullable();
                $table->enum('statutTranscription', ['EN_COURS', 'TERMINEE', 'ECHEC'])->default('EN_COURS');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (app()->environment('testing')) {
            Schema::dropIfExists('transcription');
            Schema::dropIfExists('objectif_pedagogique');
            Schema::dropIfExists('ressource');
            Schema::dropIfExists('lecon');
            Schema::dropIfExists('chapitre');
        }
    }
};
