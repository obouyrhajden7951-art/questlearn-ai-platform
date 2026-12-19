<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pages structurées des leçons générées par IA :
 * - lecon.pagesLecon : JSON [{titre, sections:[{titre,contenu}], exemples:[], pointsCles:[], resume}]
 * Rendu paginé côté étudiant ; le contenu textuel aplati reste dans
 * contenuLecon pour la recherche/RAG et les anciens clients.
 *
 * Additive et gardée par hasTable/hasColumn comme les migrations
 * précédentes : sûre sur une base importée comme sur SQLite de test.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lecon') && ! Schema::hasColumn('lecon', 'pagesLecon')) {
            Schema::table('lecon', function (Blueprint $table): void {
                $table->json('pagesLecon')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        if (Schema::hasTable('lecon') && Schema::hasColumn('lecon', 'pagesLecon')) {
            Schema::table('lecon', function (Blueprint $table): void {
                $table->dropColumn('pagesLecon');
            });
        }
    }
};
