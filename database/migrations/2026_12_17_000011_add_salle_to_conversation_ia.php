<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Contexte de mission du compagnon : la salle est stockée séparément du
     * chapitre afin de respecter les triggers MySQL de conversation_ia
     * (COMPAGNON_JEU => idChapitre NULL).
     */
    public function up(): void
    {
        if (Schema::hasTable('conversation_ia') && ! Schema::hasColumn('conversation_ia', 'idSalle')) {
            Schema::table('conversation_ia', function (Blueprint $table): void {
                $table->unsignedInteger('idSalle')->nullable();
                $table->index('idSalle', 'idx_conversation_salle');
            });
        }
    }

    public function down(): void
    {
        // Migration additive conservée sans suppression destructive.
    }
};
