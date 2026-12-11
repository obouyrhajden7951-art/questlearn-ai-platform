<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Safe migration for Phase 8: only creates tables if they do not exist
     * (e.g. for SQLite in-memory test environment). Does not alter existing MySQL tables.
     */
    public function up(): void
    {
        // 1. Table notion_pedagogique
        if (! Schema::hasTable('notion_pedagogique')) {
            Schema::create('notion_pedagogique', function (Blueprint $table): void {
                $table->increments('idNotion');
                $table->unsignedInteger('idAnalyse');
                $table->string('nomNotion', 200);
                $table->text('definition')->nullable();
                $table->enum('difficulteEstimee', ['FACILE', 'MOYENNE', 'DIFFICILE'])->nullable();

                $table->index('idAnalyse', 'idx_notion_analyse');
            });
        }

        // 2. Table conversation_ia
        if (! Schema::hasTable('conversation_ia')) {
            Schema::create('conversation_ia', function (Blueprint $table): void {
                $table->increments('idConversation');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idChapitre')->nullable();
                $table->unsignedInteger('idPersonnage')->nullable();
                $table->enum('typeConversation', ['CHATBOT_COURS', 'COMPAGNON_JEU']);
                $table->dateTime('dateDebutConversationIA')->useCurrent();
                $table->dateTime('dateFinConversationIA')->nullable();

                $table->index('idUtilisateur', 'idx_conversation_utilisateur');
                $table->index('idChapitre', 'idx_conversation_chapitre');
                $table->index('idPersonnage', 'idx_conversation_personnage');
            });
        }

        // 3. Table message_ia
        if (! Schema::hasTable('message_ia')) {
            Schema::create('message_ia', function (Blueprint $table): void {
                $table->increments('idMessage');
                $table->unsignedInteger('idConversation');
                $table->enum('roleMessage', ['ETUDIANT', 'IA']);
                $table->longText('contenuMessageIA');
                $table->dateTime('dateEnvoi')->useCurrent();

                $table->index('idConversation', 'idx_message_conversation');
            });
        }

        // 4. Table difficulte_etudiant
        if (! Schema::hasTable('difficulte_etudiant')) {
            Schema::create('difficulte_etudiant', function (Blueprint $table): void {
                $table->increments('idDifficulte');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idNotion');
                $table->text('descriptionDifficulteEtudiant');
                $table->enum('niveauDifficulte', ['FAIBLE', 'MOYEN', 'ELEVE']);
                $table->unsignedInteger('nombreOccurrences')->default(1);
                $table->dateTime('datePremiereDetection')->useCurrent();
                $table->dateTime('dateDerniereDetection')->useCurrent();
                $table->enum('statutDifficulteEtudiant', ['A_TRAITER', 'EN_COURS', 'SURMONTEE'])->default('A_TRAITER');

                $table->unique(['idUtilisateur', 'idNotion'], 'uq_difficulte_utilisateur_notion');
                $table->index('idNotion', 'idx_difficulte_notion');
            });
        }

        // 5. Table maitrise_notion
        if (! Schema::hasTable('maitrise_notion')) {
            Schema::create('maitrise_notion', function (Blueprint $table): void {
                $table->increments('idMaitrise');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idNotion');
                $table->enum('niveauMaitrise', ['NON_ACQUISE', 'EN_COURS', 'ACQUISE']);
                $table->decimal('scoreMoyen', 5, 2);
                $table->dateTime('dateMiseAJour')->useCurrent();

                $table->unique(['idUtilisateur', 'idNotion'], 'uq_maitrise_utilisateur_notion');
                $table->index('idNotion', 'idx_maitrise_notion');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (app()->environment('testing')) {
            Schema::dropIfExists('maitrise_notion');
            Schema::dropIfExists('difficulte_etudiant');
            Schema::dropIfExists('message_ia');
            Schema::dropIfExists('conversation_ia');
            Schema::dropIfExists('notion_pedagogique');
        }
    }
};
