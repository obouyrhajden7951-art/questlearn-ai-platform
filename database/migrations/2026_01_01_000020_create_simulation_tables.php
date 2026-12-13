<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('simulations')) {
            Schema::create('simulations', function (Blueprint $t): void {
                $t->id();
                $t->unsignedBigInteger('idCours')->index();
                $t->unsignedBigInteger('idChapitre')->index();
                $t->unsignedBigInteger('idCreateur');
                $t->string('titre', 200);
                $t->text('description')->nullable();
                $t->string('template_id', 50);
                $t->json('configuration');
                $t->json('validation_report')->nullable();
                $t->string('status', 20)->default('GENERATING')->index(); // GENERATING|NEEDS_REVIEW|APPROVED|PUBLISHED|FAILED
                $t->unsignedInteger('version')->default(1);
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('simulation_attempts')) {
            Schema::create('simulation_attempts', function (Blueprint $t): void {
                $t->id();
                $t->unsignedBigInteger('simulation_id')->index();
                $t->unsignedBigInteger('idUtilisateur')->index();
                $t->decimal('score', 4, 2)->nullable();
                $t->unsignedTinyInteger('stars')->default(0);
                $t->json('answers')->nullable();
                $t->string('status', 20)->default('IN_PROGRESS');
                $t->timestamp('started_at')->useCurrent();
                $t->timestamp('completed_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('simulation_attempts');
        Schema::dropIfExists('simulations');
    }
};
