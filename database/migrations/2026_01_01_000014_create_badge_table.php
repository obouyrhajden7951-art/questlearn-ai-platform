<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('badge')) {
            Schema::create('badge', function (Blueprint $table): void {
                $table->increments('idBadge');
                $table->string('codeBadge', 64)->unique('uq_badge_code');
                $table->string('nomBadge', 120);
                $table->text('descriptionBadge');
                $table->string('iconeBadge', 255)->nullable();
                $table->string('categorieBadge', 50)->nullable();
                $table->boolean('actif')->default(true);
                $table->dateTime('dateCreationBadge')->useCurrent();
                $table->dateTime('dateMiseAJourBadge')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        if (app()->environment('testing')) {
            Schema::dropIfExists('badge');
        }
    }
};
