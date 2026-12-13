<?php

namespace Database\Seeders;

use App\Models\{AppartenanceGroupe, Chapitre, Cours, Groupe, Lecon, Parcours, Utilisateur};
use Illuminate\Database\Seeder;

/** Données minimales pour essayer le Simulation Studio. Usage : php artisan db:seed --class=SimulationDemoSeeder */
class SimulationDemoSeeder extends Seeder
{
    public function run(): void
    {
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
