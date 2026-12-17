<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('commentaire_utilisateur')) {
            Schema::create('commentaire_utilisateur', function (Blueprint $table): void {
                $table->increments('idCommentaire');
                $table->unsignedInteger('idUtilisateur');
                $table->string('contenu', 500);
                $table->timestamps();

                $table->foreign('idUtilisateur')
                    ->references('idUtilisateur')
                    ->on('utilisateur')
                    ->cascadeOnDelete();
                $table->index('idCommentaire', 'idx_commentaire_recente');
            });
        }
    }

    public function down(): void
    {
        if (app()->environment('testing') && Schema::hasTable('commentaire_utilisateur')) {
            Schema::dropIfExists('commentaire_utilisateur');
        }
    }
};
