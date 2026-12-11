<?php

namespace Database\Seeders;

use App\Models\Utilisateur;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Compte de démonstration pour tester le chatbot RAG de bout en bout.
 *
 * DEV UNIQUEMENT : les mots de passe par défaut ci-dessous sont publics
 * (ils figurent dans scripts/smoke-test.ps1 du backend Express). En
 * production, fournir CHATBOT_DEMO_ADMIN_PASSWORD /
 * CHATBOT_DEMO_STUDENT_PASSWORD via l'environnement, ou ne jamais
 * exécuter ce seeder.
 *
 * Usage :
 *   php artisan db:seed --class=ChatbotDemoSeeder
 */
class ChatbotDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Garde-fou production : les comptes démo ne doivent jamais être (re)créés en production.
        if (app()->environment('production') && ! env('CHATBOT_DEMO_ALLOW_IN_PRODUCTION')) {
            if ($this->command) {
                $this->command->warn('Seeder démo refusé en production. Créez les comptes réels via : php artisan questlearn:create-admin');
            }

            return;
        }

        $adminPassword = (string) env('CHATBOT_DEMO_ADMIN_PASSWORD', 'Admin12345!');
        $studentPassword = (string) env('CHATBOT_DEMO_STUDENT_PASSWORD', 'Etudiant123!');

        Utilisateur::query()->updateOrCreate(
            ['idUtilisateur' => 1],
            [
                'nomUtilisateur' => 'Admin',
                'prenomUtilisateur' => 'Demo',
                'email' => 'admin.demo@questlearn.example',
                'motDePasse' => Hash::make($adminPassword),
                'role' => Utilisateur::ROLE_ADMIN,
                'statutUtilisateur' => true,
                'dateCreationUtilisateur' => now(),
            ]
        );

        Utilisateur::query()->updateOrCreate(
            ['idUtilisateur' => 2],
            [
                'nomUtilisateur' => 'Etudiant',
                'prenomUtilisateur' => 'Demo',
                'email' => 'etudiant.demo@questlearn.example',
                'motDePasse' => Hash::make($studentPassword),
                'role' => Utilisateur::ROLE_ETUDIANT,
                'statutUtilisateur' => true,
                'dateCreationUtilisateur' => now(),
            ]
        );
    }
}
