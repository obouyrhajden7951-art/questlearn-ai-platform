<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Safe migration: only creates utilisateur table if it does not already exist
     * (e.g. for SQLite in-memory test suites). Leaves existing MySQL table untouched.
     */
    public function up(): void
    {
        if (! Schema::hasTable('utilisateur')) {
            Schema::create('utilisateur', function (Blueprint $table): void {
                $table->increments('idUtilisateur');
                $table->string('nomUtilisateur', 100);
                $table->string('prenomUtilisateur', 100);
                $table->string('email', 150)->unique('uq_utilisateur_email');
                $table->string('motDePasse', 255);
                $table->enum('role', ['ADMIN', 'ETUDIANT']);
                $table->dateTime('dateCreationUtilisateur')->useCurrent();
                $table->tinyInteger('statutUtilisateur')->default(1);
                $table->dateTime('dateChoixPersonnage')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Protected: do not drop in production
        if (app()->environment('testing')) {
            Schema::dropIfExists('utilisateur');
        }
    }
};
