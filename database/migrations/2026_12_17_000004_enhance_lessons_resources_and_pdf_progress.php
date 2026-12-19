<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('chapitre') && ! Schema::hasColumn('chapitre', 'statutPublication')) {
            Schema::table('chapitre', function (Blueprint $table): void {
                $table->string('statutPublication', 20)->default('PUBLIE')->after('ordreChapitre');
            });
        }

        if (Schema::hasTable('lecon')) {
            Schema::table('lecon', function (Blueprint $table): void {
                if (! Schema::hasColumn('lecon', 'statutPublication')) {
                    $table->string('statutPublication', 20)->default('PUBLIE')->after('ordreLecon');
                }
                if (! Schema::hasColumn('lecon', 'blocsInteractifs')) {
                    $table->json('blocsInteractifs')->nullable()->after('pagesLecon');
                }
                if (! Schema::hasColumn('lecon', 'dureeEstimeeMinutes')) {
                    $table->unsignedInteger('dureeEstimeeMinutes')->default(15)->after('statutPublication');
                }
            });
        }

        if (Schema::hasTable('ressource')) {
            Schema::table('ressource', function (Blueprint $table): void {
                if (! Schema::hasColumn('ressource', 'tailleOctets')) {
                    $table->unsignedBigInteger('tailleOctets')->nullable()->after('descriptionRessource');
                }
                if (! Schema::hasColumn('ressource', 'mimeTypeReel')) {
                    $table->string('mimeTypeReel', 120)->nullable()->after('tailleOctets');
                }
                if (! Schema::hasColumn('ressource', 'estTelechargeable')) {
                    $table->boolean('estTelechargeable')->default(true)->after('mimeTypeReel');
                }
                if (! Schema::hasColumn('ressource', 'estPresentation')) {
                    $table->boolean('estPresentation')->default(false)->after('estTelechargeable');
                }
            });
        }

        if (! Schema::hasTable('progression_ressource_pdf')) {
            Schema::create('progression_ressource_pdf', function (Blueprint $table): void {
                $table->increments('idProgressionPdf');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idRessource');
                $table->unsignedInteger('dernierePage')->default(1);
                $table->unsignedInteger('totalPages')->default(1);
                $table->decimal('pourcentageLecture', 5, 2)->default(0.00);
                $table->dateTime('dateDerniereLecture')->useCurrent();

                $table->unique(['idUtilisateur', 'idRessource'], 'uq_prog_pdf_user_res');
            });
        }

        if (! Schema::hasTable('progression_lecon')) {
            Schema::create('progression_lecon', function (Blueprint $table): void {
                $table->increments('idProgressionLecon');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idLecon');
                $table->string('statutLecon', 20)->default('NON_COMMENCE');
                $table->decimal('pourcentage', 5, 2)->default(0.00);
                $table->json('blocsCompletesJson')->nullable();
                $table->decimal('scoreVerification', 5, 2)->nullable();
                $table->dateTime('dateDebut')->nullable();
                $table->dateTime('dateCompletion')->nullable();

                $table->unique(['idUtilisateur', 'idLecon'], 'uq_prog_lecon_user_lecon');
            });
        }
    }

    public function down(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        Schema::dropIfExists('progression_lecon');
        Schema::dropIfExists('progression_ressource_pdf');
    }
};
