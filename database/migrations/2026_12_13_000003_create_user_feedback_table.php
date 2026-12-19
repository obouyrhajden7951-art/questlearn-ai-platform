<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('avis_utilisateur')) {
            return;
        }

        Schema::create('avis_utilisateur', function (Blueprint $table): void {
            $table->increments('idAvis');
            $table->unsignedInteger('idUtilisateur');
            $table->unsignedTinyInteger('note');
            $table->text('commentaire')->nullable();
            $table->timestamps();

            $table->foreign('idUtilisateur')
                ->references('idUtilisateur')
                ->on('utilisateur')
                ->cascadeOnDelete();
            $table->index('created_at', 'idx_avis_utilisateur_recent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avis_utilisateur');
    }
};
