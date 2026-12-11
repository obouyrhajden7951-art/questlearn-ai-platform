<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transaction_xp')) {
            Schema::create('transaction_xp', function (Blueprint $table): void {
                $table->increments('idTransactionXP');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idRegleXP');
                $table->unsignedInteger('montantXP');
                $table->unsignedInteger('idTentative')->nullable();
                $table->unsignedInteger('idProgression')->nullable();
                $table->unsignedInteger('idParcours')->nullable();
                $table->string('cleIdempotence', 160);
                $table->string('motif', 250);
                $table->dateTime('dateTransactionXP')->useCurrent();

                $table->unique(['idUtilisateur', 'cleIdempotence'], 'uq_transaction_xp_idempotence');
                $table->index(['idUtilisateur', 'dateTransactionXP'], 'idx_transaction_xp_utilisateur_date');
                $table->index(['idRegleXP', 'dateTransactionXP'], 'idx_transaction_xp_regle_date');
                $table->index('idTentative', 'idx_transaction_xp_tentative');
                $table->index('idProgression', 'idx_transaction_xp_progression');
                $table->index('idParcours', 'idx_transaction_xp_parcours');

                $table->foreign('idUtilisateur', 'fk_transaction_xp_utilisateur')
                    ->references('idUtilisateur')->on('utilisateur')
                    ->cascadeOnUpdate()->restrictOnDelete();
                $table->foreign('idRegleXP', 'fk_transaction_xp_regle')
                    ->references('idRegleXP')->on('regle_xp')
                    ->cascadeOnUpdate()->restrictOnDelete();
                $table->foreign('idTentative', 'fk_transaction_xp_tentative')
                    ->references('idTentative')->on('tentative')
                    ->cascadeOnUpdate()->restrictOnDelete();
                $table->foreign('idProgression', 'fk_transaction_xp_progression')
                    ->references('idProgression')->on('progression_etudiant')
                    ->cascadeOnUpdate()->restrictOnDelete();
                $table->foreign('idParcours', 'fk_transaction_xp_parcours')
                    ->references('idParcours')->on('parcours')
                    ->cascadeOnUpdate()->restrictOnDelete();
            });
        }

        if (DB::getDriverName() === 'sqlite') {
            foreach (['insert', 'update'] as $operation) {
                $triggerEvent = strtoupper($operation);
                DB::unprepared(<<<SQL
                    CREATE TRIGGER IF NOT EXISTS trg_transaction_xp_checks_{$operation}
                    BEFORE {$triggerEvent} ON transaction_xp
                    WHEN NEW.montantXP <= 0 OR
                        ((NEW.idTentative IS NOT NULL) +
                         (NEW.idProgression IS NOT NULL) +
                         (NEW.idParcours IS NOT NULL)) <> 1
                    BEGIN
                        SELECT RAISE(ABORT, 'transaction_xp requires a positive amount and exactly one source');
                    END
                SQL);
            }
        } elseif (DB::getDriverName() === 'mysql') {
            // MariaDB rejette le CHECK multi-colonnes "exactement une source"
            // (SQLSTATE 1901) : on utilise un trigger SIGNAL, équivalent et idempotent.
            $montantCheckExists = (int) DB::scalar(
                "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
                 WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'transaction_xp'
                   AND CONSTRAINT_NAME = 'chk_transaction_xp_montant'"
            );
            if ($montantCheckExists === 0) {
                DB::statement('ALTER TABLE transaction_xp ADD CONSTRAINT chk_transaction_xp_montant CHECK (montantXP > 0)');
            }

            foreach (['insert' => 'INSERT', 'update' => 'UPDATE'] as $suffix => $event) {
                DB::unprepared("DROP TRIGGER IF EXISTS trg_transaction_xp_checks_{$suffix}");
                DB::unprepared(<<<SQL
                    CREATE TRIGGER trg_transaction_xp_checks_{$suffix}
                    BEFORE {$event} ON transaction_xp
                    FOR EACH ROW
                    BEGIN
                        IF ((NEW.idTentative IS NOT NULL) +
                            (NEW.idProgression IS NOT NULL) +
                            (NEW.idParcours IS NOT NULL)) <> 1 THEN
                            SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'transaction_xp exige exactement une source (tentative, progression ou parcours)';
                        END IF;
                    END
                SQL);
            }
        }
    }

    public function down(): void
    {
        if (app()->environment('testing')) {
            if (DB::getDriverName() === 'sqlite') {
                DB::unprepared('DROP TRIGGER IF EXISTS trg_transaction_xp_checks_update');
                DB::unprepared('DROP TRIGGER IF EXISTS trg_transaction_xp_checks_insert');
            }

            Schema::dropIfExists('transaction_xp');
        }
    }
};
