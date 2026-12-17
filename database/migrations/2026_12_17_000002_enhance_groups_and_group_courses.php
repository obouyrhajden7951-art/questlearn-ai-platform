<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('groupe_cours')) {
            Schema::create('groupe_cours', function (Blueprint $table): void {
                $table->increments('idGroupeCours');
                $table->unsignedInteger('idGroupe');
                $table->unsignedInteger('idCours');
                $table->unsignedInteger('idParcours')->nullable();
                $table->boolean('estPrincipal')->default(false);
                $table->dateTime('dateAssociation')->useCurrent();

                $table->unique(['idGroupe', 'idCours'], 'uk_groupe_cours');
                $table->index('idCours', 'idx_groupe_cours_cours');
            });
        } else {
            Schema::table('groupe_cours', function (Blueprint $table): void {
                if (! Schema::hasColumn('groupe_cours', 'idParcours')) {
                    $table->unsignedInteger('idParcours')->nullable()->after('idCours');
                }
                if (! Schema::hasColumn('groupe_cours', 'estPrincipal')) {
                    $table->boolean('estPrincipal')->default(false)->after('idParcours');
                }
                if (! Schema::hasColumn('groupe_cours', 'dateAssociation')) {
                    $table->dateTime('dateAssociation')->nullable()->after('estPrincipal');
                }
            });
        }

        if (Schema::hasTable('groupe') && Schema::hasTable('groupe_cours')) {
            DB::table('groupe')
                ->whereNotNull('idCours')
                ->orderBy('idGroupe')
                ->chunkById(200, function ($groupes): void {
                    foreach ($groupes as $groupe) {
                        $exists = DB::table('groupe_cours')
                            ->where('idGroupe', $groupe->idGroupe)
                            ->where('idCours', $groupe->idCours)
                            ->exists();

                        if (! $exists) {
                            DB::table('groupe_cours')->insert([
                                'idGroupe' => $groupe->idGroupe,
                                'idCours' => $groupe->idCours,
                                'idParcours' => $groupe->idParcours ?? null,
                                'estPrincipal' => true,
                                'dateAssociation' => $groupe->dateCreationGroupe ?? now(),
                            ]);
                        }
                    }
                }, 'idGroupe');

            if (! Schema::hasColumn('groupe', 'dateArchivage')) {
                Schema::table('groupe', function (Blueprint $table): void {
                    $table->dateTime('dateArchivage')->nullable()->after('statutGroupe');
                });
            }

            $driver = DB::getDriverName();
            if ($driver === 'mysql') {
                DB::statement("ALTER TABLE `groupe` MODIFY `statutGroupe` ENUM('ACTIF','INACTIF','ARCHIVE') NOT NULL DEFAULT 'ACTIF'");
            } elseif ($driver === 'sqlite') {
                Schema::table('groupe', function (Blueprint $table): void {
                    $table->string('statutGroupe', 20)->default('ACTIF')->change();
                });
            }
        }

        if (Schema::hasTable('appartenance_groupe')) {
            if (! Schema::hasColumn('appartenance_groupe', 'motif')) {
                Schema::table('appartenance_groupe', function (Blueprint $table): void {
                    $table->string('motif', 250)->nullable()->after('statutAppartenanceGroupe');
                });
            }

            // Si le schéma MySQL possède l'index historique limitant à 1 groupe actif,
            // le remplacer proprement pour autoriser le multi-groupes sans doublon sur un même groupe.
            if (DB::getDriverName() === 'mysql') {
                $dbName = DB::getDatabaseName();
                $legacyIdx = DB::table('information_schema.statistics')
                    ->where('table_schema', $dbName)
                    ->where('table_name', 'appartenance_groupe')
                    ->where('index_name', 'uq_appartenance_etudiant_actif')
                    ->exists();
                if ($legacyIdx) {
                    DB::statement('ALTER TABLE `appartenance_groupe` DROP INDEX `uq_appartenance_etudiant_actif`');
                }
            }
        }
    }

    public function down(): void
    {
        if (! app()->environment('testing')) {
            return;
        }
        // Additive columns kept in testing rollback handled by base migrations
    }
};
