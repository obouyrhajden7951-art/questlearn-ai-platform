<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('salle_jeu')) {
            Schema::table('salle_jeu', function (Blueprint $table): void {
                if (! Schema::hasColumn('salle_jeu', 'scoreMinimumSalle')) {
                    $table->decimal('scoreMinimumSalle', 5, 2)->nullable();
                }
                if (! Schema::hasColumn('salle_jeu', 'nbActivitesObligatoires')) {
                    $table->unsignedInteger('nbActivitesObligatoires')->nullable();
                }
                if (! Schema::hasColumn('salle_jeu', 'activitesIndispensablesJson')) {
                    $table->json('activitesIndispensablesJson')->nullable();
                }
            });
        }

        if (Schema::hasTable('progression_etudiant')) {
            Schema::table('progression_etudiant', function (Blueprint $table): void {
                if (! Schema::hasColumn('progression_etudiant', 'scoreSalle')) {
                    $table->decimal('scoreSalle', 5, 2)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // Migration additive conservée sans suppression destructive en production
    }
};
