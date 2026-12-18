<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extension modulaire du moteur Escape Game :
     * - ordre et caractère obligatoire/facultatif des défis d'une salle ;
     * - déblocage séquentiel configurable des défis ;
     * - support des défis collaboratifs ;
     * - notion pédagogique associée à une question (feedback / révision).
     */
    public function up(): void
    {
        if (Schema::hasTable('defi')) {
            Schema::table('defi', function (Blueprint $table): void {
                if (! Schema::hasColumn('defi', 'ordreDefi')) {
                    $table->unsignedInteger('ordreDefi')->default(1);
                }
                if (! Schema::hasColumn('defi', 'estObligatoire')) {
                    $table->boolean('estObligatoire')->default(true);
                }
                if (! Schema::hasColumn('defi', 'estCollaboratif')) {
                    $table->boolean('estCollaboratif')->default(false);
                }
                if (! Schema::hasColumn('defi', 'tailleEquipeMax')) {
                    $table->unsignedTinyInteger('tailleEquipeMax')->nullable();
                }
            });
        }

        if (Schema::hasTable('salle_jeu')) {
            Schema::table('salle_jeu', function (Blueprint $table): void {
                if (! Schema::hasColumn('salle_jeu', 'deblocageSequentielDefis')) {
                    $table->boolean('deblocageSequentielDefis')->default(false);
                }
            });
        }

        if (Schema::hasTable('question_defi')) {
            Schema::table('question_defi', function (Blueprint $table): void {
                if (! Schema::hasColumn('question_defi', 'notionLiee')) {
                    $table->string('notionLiee', 120)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // Migration additive : aucune suppression destructive en production.
    }
};
