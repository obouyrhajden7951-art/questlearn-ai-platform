<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Une salle accepte un défi de chaque type (ex. un QCM et une vidéo interactive).
    public function up(): void
    {
        if (! Schema::hasTable('defi')) {
            return;
        }

        $hasTypeIndex = Schema::hasIndex('defi', 'uq_defi_salle_type');
        $hasSingleRoomIndex = Schema::hasIndex('defi', 'uq_defi_salle');

        Schema::table('defi', function (Blueprint $table) use ($hasTypeIndex, $hasSingleRoomIndex): void {
            if (! $hasTypeIndex) {
                $table->unique(['idSalle', 'typeDefi'], 'uq_defi_salle_type');
            }
            if ($hasSingleRoomIndex) {
                $table->dropUnique('uq_defi_salle');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('defi')) {
            return;
        }

        $hasTypeIndex = Schema::hasIndex('defi', 'uq_defi_salle_type');
        $hasSingleRoomIndex = Schema::hasIndex('defi', 'uq_defi_salle');

        Schema::table('defi', function (Blueprint $table) use ($hasTypeIndex, $hasSingleRoomIndex): void {
            if (! $hasSingleRoomIndex) {
                $table->unique('idSalle', 'uq_defi_salle');
            }
            if ($hasTypeIndex) {
                $table->dropUnique('uq_defi_salle_type');
            }
        });
    }
};
