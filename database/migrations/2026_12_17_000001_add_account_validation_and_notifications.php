<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('utilisateur')) {
            Schema::table('utilisateur', function (Blueprint $table): void {
                if (! Schema::hasColumn('utilisateur', 'statutCompte')) {
                    $table->string('statutCompte', 20)->default('VALIDE')->after('statutUtilisateur');
                }
                if (! Schema::hasColumn('utilisateur', 'telephone')) {
                    $table->string('telephone', 30)->nullable()->after('email');
                }
                if (! Schema::hasColumn('utilisateur', 'niveauEtude')) {
                    $table->string('niveauEtude', 100)->nullable()->after('telephone');
                }
                if (! Schema::hasColumn('utilisateur', 'etablissement')) {
                    $table->string('etablissement', 150)->nullable()->after('niveauEtude');
                }
                if (! Schema::hasColumn('utilisateur', 'motifDecision')) {
                    $table->text('motifDecision')->nullable()->after('statutCompte');
                }
                if (! Schema::hasColumn('utilisateur', 'dateDecisionStatut')) {
                    $table->dateTime('dateDecisionStatut')->nullable()->after('motifDecision');
                }
                if (! Schema::hasColumn('utilisateur', 'idAdminDecision')) {
                    $table->unsignedInteger('idAdminDecision')->nullable()->after('dateDecisionStatut');
                }
            });

            DB::table('utilisateur')->where('statutUtilisateur', 1)->update(['statutCompte' => 'VALIDE']);
            DB::table('utilisateur')->where('statutUtilisateur', 0)->update(['statutCompte' => 'SUSPENDU']);
        }

        if (! Schema::hasTable('decision_compte')) {
            Schema::create('decision_compte', function (Blueprint $table): void {
                $table->increments('idDecisionCompte');
                $table->unsignedInteger('idUtilisateur');
                $table->unsignedInteger('idAdmin');
                $table->string('ancienStatut', 20);
                $table->string('nouveauStatut', 20);
                $table->text('motif')->nullable();
                $table->dateTime('dateDecision')->useCurrent();

                $table->index('idUtilisateur', 'idx_decision_compte_user');
                $table->index('idAdmin', 'idx_decision_compte_admin');
            });
        }

        if (! Schema::hasTable('notification_utilisateur')) {
            Schema::create('notification_utilisateur', function (Blueprint $table): void {
                $table->increments('idNotificationUser');
                $table->unsignedInteger('idUtilisateurDestinataire');
                $table->string('typeNotification', 50);
                $table->string('titre', 200);
                $table->text('message');
                $table->json('donneesJson')->nullable();
                $table->boolean('estLue')->default(false);
                $table->dateTime('dateCreation')->useCurrent();
                $table->dateTime('dateLecture')->nullable();

                $table->index(['idUtilisateurDestinataire', 'estLue'], 'idx_notif_user_lue');
            });
        }
    }

    public function down(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        Schema::dropIfExists('notification_utilisateur');
        Schema::dropIfExists('decision_compte');
    }
};
