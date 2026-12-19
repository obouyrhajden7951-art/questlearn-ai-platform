<?php

namespace Database\Seeders;

use App\Models\{AppartenanceGroupe, Chapitre, Cours, EtapeParcours, Groupe, Lecon, Parcours, SalleJeu, Utilisateur};
use Illuminate\Database\Seeder;
use RuntimeException;

/** Données minimales pour essayer le Simulation Studio. Usage : php artisan db:seed --class=SimulationDemoSeeder */
class SimulationDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('SimulationDemoSeeder is restricted to local/testing environments.');
        }

        $admin = Utilisateur::where('role', Utilisateur::ROLE_ADMIN)->firstOrFail();
        $etudiant = Utilisateur::where('email', 'etudiant.demo@questlearn.example')->firstOrFail();

        $cours = Cours::firstOrCreate(['titreCours' => 'Architecture des Ordinateurs (démo)'], [
            'idUtilisateurCreateur' => $admin->idUtilisateur, 'descriptionCours' => 'Cours de démonstration', 'statutCours' => 'PUBLIE',
        ]);
        $chapitre = Chapitre::firstOrCreate(['idCours' => $cours->idCours, 'ordreChapitre' => 1], [
            'titreChapitre' => 'Représentation binaire', 'descriptionChapitre' => 'Bases 2, 8, 16.',
        ]);
        Lecon::firstOrCreate(['idChapitre' => $chapitre->idChapitre, 'ordreLecon' => 1], [
            'titreLecon' => 'Conversions',
            'contenuLecon' => "Un octet contient 8 bits. Avec n bits on représente 2^n valeurs.\nExemples : 43 = 101011 en binaire (00101011 sur 8 bits), 105 = 01101001, 15 = 00001111, 255 = 11111111.\nChaque bit vaut une puissance de 2 : 128, 64, 32, 16, 8, 4, 2, 1.",
        ]);

        $parcours = Parcours::firstOrCreate(['idCours' => $cours->idCours, 'nomParcours' => 'Parcours démo'], ['statutParcours' => 'ACTIF']);
        // Salle de jeu vide : c'est ici que `php artisan game:match` créera le jeu d'association.
        $salle = SalleJeu::firstOrCreate(['idChapitre' => $chapitre->idChapitre], ['nomSalle' => 'Salle démo', 'ordreSalleJeu' => 1, 'typeSalle' => 'NIVEAU']);
        EtapeParcours::firstOrCreate(['idParcours' => $parcours->idParcours, 'idSalle' => $salle->idSalle], ['ordreEtapeParcours' => 1]);

        // Une salle de jeu pour ce chapitre : nécessaire pour la commande game:match.
        $salle = SalleJeu::firstOrCreate(['idChapitre' => $chapitre->idChapitre], ['nomSalle' => 'Salle démo', 'ordreSalleJeu' => 1, 'typeSalle' => 'NIVEAU']);
        EtapeParcours::firstOrCreate(['idParcours' => $parcours->idParcours, 'idSalle' => $salle->idSalle], ['ordreEtapeParcours' => 1]);
        $this->command?->info("Salle de jeu créée : ID {$salle->idSalle}. Pour le jeu d'association : php artisan game:match {$salle->idSalle}");

        $groupe = Groupe::firstOrCreate(['nomGroupe' => 'Groupe démo'], [
            'idCours' => $cours->idCours, 'idParcours' => $parcours->idParcours, 'statutGroupe' => 'ACTIF',
        ]);
        if (! AppartenanceGroupe::where('idUtilisateur', $etudiant->idUtilisateur)->where('statutAppartenanceGroupe', 'ACTIF')->exists()) {
            AppartenanceGroupe::create([
                'idUtilisateur' => $etudiant->idUtilisateur, 'idGroupe' => $groupe->idGroupe,
                'dateDebutAppartenanceGroupe' => now(), 'statutAppartenanceGroupe' => 'ACTIF',
            ]);
        }
    }
}
