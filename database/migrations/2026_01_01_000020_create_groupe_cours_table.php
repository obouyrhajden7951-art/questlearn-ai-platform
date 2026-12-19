<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Groupes multi-cours : un groupe peut être associé à plusieurs cours
 * publiés (table pivot groupe_cours). Le cours principal historique
 * (groupe.idCours + parcours lié) est inchangé : la pivot est
 * initialisée par backfill depuis groupe.idCours.
 *
 * Additive et gardée (hasTable) comme les migrations précédentes.
 * Jamais jouée sur la base principale questlearn_ai par les tests.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('groupe_cours')) {
            Schema::create('groupe_cours', function (Blueprint $table): void {
                $table->increments('idGroupeCours');
                $table->unsignedInteger('idGroupe');
                $table->unsignedInteger('idCours');
                $table->unique(['idGroupe', 'idCours'], 'uk_groupe_cours');
                $table->index('idCours', 'idx_groupe_cours_cours');
            });
        }

        if (Schema::hasTable('groupe') && Schema::hasColumn('groupe', 'idCours')) {
            DB::table('groupe')
                ->whereNotNull('idCours')
                ->orderBy('idGroupe')
                ->chunkById(200, function ($groupes): void {
                    foreach ($groupes as $groupe) {
                        DB::table('groupe_cours')->insertOrIgnore([
                            'idGroupe' => $groupe->idGroupe,
                            'idCours' => $groupe->idCours,
                        ]);
                    }
                }, 'idGroupe');
        }
    }

    public function down(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        Schema::dropIfExists('groupe_cours');
    }
};
