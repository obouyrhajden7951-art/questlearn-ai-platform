<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Une salle accepte un défi de chaque type (ex. un QCM et une vidéo interactive).
    public function up(): void
    {
        Schema::table('defi', function (Blueprint $table): void {
            // Le nouvel index est créé avant la suppression : la clé étrangère sur idSalle en a besoin.
            $table->unique(['idSalle', 'typeDefi'], 'uq_defi_salle_type');
            $table->dropUnique('uq_defi_salle');
        });
    }

    public function down(): void
    {
        Schema::table('defi', function (Blueprint $table): void {
            $table->unique('idSalle', 'uq_defi_salle');
            $table->dropUnique('uq_defi_salle_type');
        });
    }
};
