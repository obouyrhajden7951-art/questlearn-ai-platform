<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_generation_log')) {
            Schema::create('ai_generation_log', function (Blueprint $table): void {
                $table->increments('idLog');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idCours')->nullable();
                $table->unsignedInteger('idChapitre')->nullable();
                $table->unsignedInteger('idLecon')->nullable();
                $table->unsignedInteger('idDefi')->nullable();
                $table->string('provider', 40)->default('cloudflare');
                $table->string('modele', 150);
                $table->string('typeActivite', 50);
                $table->string('statut', 30)->default('SUCCES');
                $table->unsignedInteger('promptTokens')->default(0);
                $table->unsignedInteger('completionTokens')->default(0);
                $table->unsignedInteger('totalTokens')->default(0);
                $table->unsignedInteger('latenceMs')->default(0);
                $table->text('messageErreur')->nullable();
                $table->json('parametresJson')->nullable();
                $table->dateTime('dateCreation')->useCurrent();

                $table->index(['idUtilisateur', 'dateCreation'], 'idx_ai_log_user_date');
                $table->index(['idChapitre', 'typeActivite'], 'idx_ai_log_chap_type');
            });
        }
    }

    public function down(): void
    {
        if (app()->environment('testing')) {
            Schema::dropIfExists('ai_generation_log');
        }
    }
};
