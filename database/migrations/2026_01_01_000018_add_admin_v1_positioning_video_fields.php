<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajouts additifs V1 (aucune donnée existante modifiée) :
 * - test_positionnement.statutTestPositionnement (publication admin)
 * - resultat_positionnement : validation admin du diagnostic (score jamais modifié)
 * - ressource.urlExterne (vidéos externes YouTube/Vimeo, aucun fichier requis)
 *
 * Gardée par hasTable/hasColumn comme les migrations précédentes : sûre sur
 * une base importée du schéma SQL comme sur SQLite de test.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('test_positionnement') && ! Schema::hasColumn('test_positionnement', 'statutTestPositionnement')) {
            Schema::table('test_positionnement', function (Blueprint $table): void {
                $table->enum('statutTestPositionnement', ['BROUILLON', 'PUBLIE', 'DESACTIVE'])->default('PUBLIE');
            });
        }

        if (Schema::hasTable('resultat_positionnement')) {
            Schema::table('resultat_positionnement', function (Blueprint $table): void {
                if (! Schema::hasColumn('resultat_positionnement', 'statutValidation')) {
                    $table->enum('statutValidation', ['EN_ATTENTE', 'VALIDE', 'REVISE'])->default('EN_ATTENTE');
                }
                if (! Schema::hasColumn('resultat_positionnement', 'commentaireAdmin')) {
                    $table->text('commentaireAdmin')->nullable();
                }
                if (! Schema::hasColumn('resultat_positionnement', 'idAdminValidateur')) {
                    $table->unsignedInteger('idAdminValidateur')->nullable();
                    $table->index('idAdminValidateur', 'idx_resultat_admin_validateur');
                }
                if (! Schema::hasColumn('resultat_positionnement', 'dateValidationDiagnostic')) {
                    $table->dateTime('dateValidationDiagnostic')->nullable();
                }
            });
        }

        if (Schema::hasTable('ressource') && ! Schema::hasColumn('ressource', 'urlExterne')) {
            Schema::table('ressource', function (Blueprint $table): void {
                $table->string('urlExterne', 500)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        if (Schema::hasTable('test_positionnement') && Schema::hasColumn('test_positionnement', 'statutTestPositionnement')) {
            Schema::table('test_positionnement', function (Blueprint $table): void {
                $table->dropColumn('statutTestPositionnement');
            });
        }

        if (Schema::hasTable('resultat_positionnement')) {
            Schema::table('resultat_positionnement', function (Blueprint $table): void {
                foreach (['statutValidation', 'commentaireAdmin', 'idAdminValidateur', 'dateValidationDiagnostic'] as $column) {
                    if (Schema::hasColumn('resultat_positionnement', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('ressource') && Schema::hasColumn('ressource', 'urlExterne')) {
            Schema::table('ressource', function (Blueprint $table): void {
                $table->dropColumn('urlExterne');
            });
        }
    }
};
