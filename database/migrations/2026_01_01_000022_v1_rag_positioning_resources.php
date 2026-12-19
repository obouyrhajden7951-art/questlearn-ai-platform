<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ressource') && ! Schema::hasColumn('ressource', 'idChapitre')) {
            Schema::table('ressource', function (Blueprint $table): void {
                $table->unsignedBigInteger('idChapitre')->nullable()->after('idLecon');
                $table->index('idChapitre', 'idx_ressource_chapitre');
            });
        }
        if (Schema::hasTable('ressource') && Schema::hasColumn('ressource', 'idLecon')) {
            // MariaDB/MySQL refuse le change() d'une colonne porteuse de FK :
            // déposer fk_ressource_lecon, modifier le type d'origine (INT UNSIGNED), la ré-ajouter.
            // On vérifie d'abord l'existence réelle de la contrainte : sur Postgres,
            // un DROP CONSTRAINT inexistant avorte toute la transaction de migration.
            $driver = DB::getDriverName();
            $foreignExists = false;
            if (in_array($driver, ['mysql', 'pgsql'], true)) {
                $schemaName = $driver === 'pgsql' ? 'public' : DB::getDatabaseName();
                $foreignExists = DB::table('information_schema.table_constraints')
                    ->where('constraint_schema', $schemaName)
                    ->where('table_name', 'ressource')
                    ->where('constraint_name', 'fk_ressource_lecon')
                    ->where('constraint_type', 'FOREIGN KEY')
                    ->exists();
            }

            if ($foreignExists) {
                Schema::table('ressource', function (Blueprint $table): void {
                    $table->dropForeign('fk_ressource_lecon');
                });
            }

            Schema::table('ressource', function (Blueprint $table): void {
                $table->unsignedInteger('idLecon')->nullable()->change();
            });

            if ($foreignExists) {
                Schema::table('ressource', function (Blueprint $table): void {
                    $table->foreign('idLecon', 'fk_ressource_lecon')
                        ->references('idLecon')
                        ->on('lecon')
                        ->cascadeOnUpdate()
                        ->cascadeOnDelete();
                });
            }
        }

        if (Schema::hasTable('resultat_positionnement') && ! Schema::hasColumn('resultat_positionnement', 'pointsFaibles')) {
            Schema::table('resultat_positionnement', function (Blueprint $table): void {
                $table->json('pointsFaibles')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (app()->environment('testing')) {
            if (Schema::hasTable('resultat_positionnement') && Schema::hasColumn('resultat_positionnement', 'pointsFaibles')) {
                Schema::table('resultat_positionnement', function (Blueprint $table): void {
                    $table->dropColumn('pointsFaibles');
                });
            }
            if (Schema::hasTable('ressource') && Schema::hasColumn('ressource', 'idChapitre')) {
                Schema::table('ressource', function (Blueprint $table): void {
                    $table->dropIndex('idx_ressource_chapitre');
                    $table->dropColumn('idChapitre');
                });
            }
        }
    }
};
