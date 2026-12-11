<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Image de couverture des cours (Phase 2 module gamifié) :
 * - cours.cheminImageCouverture : chemin relatif sur le disque privé
 *   (jamais exposé aux clients ; l'affichage passe par un endpoint
 *   authentifié qui vérifie les permissions).
 *
 * Additive et gardée par hasTable/hasColumn comme les migrations
 * précédentes : sûre sur une base importée comme sur SQLite de test.
 * Jamais jouée sur la base principale questlearn_ai par les tests.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cours') && ! Schema::hasColumn('cours', 'cheminImageCouverture')) {
            Schema::table('cours', function (Blueprint $table): void {
                $table->string('cheminImageCouverture', 255)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        if (Schema::hasTable('cours') && Schema::hasColumn('cours', 'cheminImageCouverture')) {
            Schema::table('cours', function (Blueprint $table): void {
                $table->dropColumn('cheminImageCouverture');
            });
        }
    }
};
