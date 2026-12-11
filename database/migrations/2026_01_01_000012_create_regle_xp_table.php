<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('regle_xp')) {
            Schema::create('regle_xp', function (Blueprint $table): void {
                $table->increments('idRegleXP');
                $table->string('codeRegleXP', 64)->unique('uq_regle_xp_code');
                $table->string('nomRegleXP', 120);
                $table->text('descriptionRegleXP')->nullable();
                $table->unsignedInteger('montantXP');
                $table->unsignedInteger('versionRegle')->default(1);
                $table->boolean('actif')->default(false);
                $table->dateTime('dateCreationRegleXP')->useCurrent();
                $table->dateTime('dateMiseAJourRegleXP')->useCurrent();
            });
        }

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER IF NOT EXISTS trg_regle_xp_valeurs_insert
                BEFORE INSERT ON regle_xp
                WHEN NEW.montantXP <= 0 OR NEW.versionRegle < 1
                BEGIN
                    SELECT RAISE(ABORT, 'montantXP must be positive and versionRegle at least 1');
                END
            SQL);
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER IF NOT EXISTS trg_regle_xp_valeurs_update
                BEFORE UPDATE ON regle_xp
                WHEN NEW.montantXP <= 0 OR NEW.versionRegle < 1
                BEGIN
                    SELECT RAISE(ABORT, 'montantXP must be positive and versionRegle at least 1');
                END
            SQL);
        } elseif (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE regle_xp ADD CONSTRAINT chk_regle_xp_montant CHECK (montantXP > 0)');
            DB::statement('ALTER TABLE regle_xp ADD CONSTRAINT chk_regle_xp_version CHECK (versionRegle >= 1)');
        }
    }

    public function down(): void
    {
        if (app()->environment('testing')) {
            if (DB::getDriverName() === 'sqlite') {
                DB::unprepared('DROP TRIGGER IF EXISTS trg_regle_xp_valeurs_update');
                DB::unprepared('DROP TRIGGER IF EXISTS trg_regle_xp_valeurs_insert');
            }

            Schema::dropIfExists('regle_xp');
        }
    }
};
