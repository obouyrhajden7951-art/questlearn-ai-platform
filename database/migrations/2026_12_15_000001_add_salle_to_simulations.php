<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('simulations', 'idSalle')) {
            Schema::table('simulations', function (Blueprint $t): void {
                $t->unsignedBigInteger('idSalle')->nullable()->after('idChapitre')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('simulations', 'idSalle')) {
            Schema::table('simulations', function (Blueprint $t): void {
                $t->dropIndex(['idSalle']);
                $t->dropColumn('idSalle');
            });
        }
    }
};
