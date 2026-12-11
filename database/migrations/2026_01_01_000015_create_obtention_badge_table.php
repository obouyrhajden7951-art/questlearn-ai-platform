<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('obtention_badge')) {
            Schema::create('obtention_badge', function (Blueprint $table): void {
                $table->increments('idObtentionBadge');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idBadge');
                $table->dateTime('dateObtention');
                $table->json('contexteObtention')->nullable();

                $table->unique(['idUtilisateur', 'idBadge'], 'uq_obtention_badge_utilisateur_badge');
                $table->index(['idUtilisateur', 'dateObtention'], 'idx_obtention_badge_utilisateur_date');

                $table->foreign('idUtilisateur', 'fk_obtention_badge_utilisateur')
                    ->references('idUtilisateur')->on('utilisateur')
                    ->cascadeOnUpdate()->restrictOnDelete();
                $table->foreign('idBadge', 'fk_obtention_badge_badge')
                    ->references('idBadge')->on('badge')
                    ->cascadeOnUpdate()->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (app()->environment('testing')) {
            Schema::dropIfExists('obtention_badge');
        }
    }
};
