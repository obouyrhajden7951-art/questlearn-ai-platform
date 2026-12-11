<?php

namespace App\Console\Commands;

use App\Models\Utilisateur;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Crée un compte administrateur de production sans mot de passe en dur :
 * le secret vient d'une variable d'environnement (QUESTLEARN_ADMIN_PASSWORD
 * par défaut) ou d'une saisie cachée interactive. Ne jamais commiter le secret.
 */
class CreateAdminUser extends Command
{
    protected $signature = 'questlearn:create-admin
                            {--email= : Adresse e-mail de l\'administrateur}
                            {--name= : Nom complet (Prénom Nom)}
                            {--password-env=QUESTLEARN_ADMIN_PASSWORD : Nom de la variable d\'environnement contenant le mot de passe}';

    protected $description = 'Crée un compte ADMIN (mot de passe via environnement ou saisie cachée, jamais en argument)';

    public function handle(): int
    {
        $emailOption = trim((string) $this->option('email'));
        $email = $emailOption !== '' ? $emailOption : trim((string) $this->ask('Adresse e-mail de l\'administrateur'));

        $validator = Validator::make(['email' => $email], [
            'email' => ['required', 'email', 'max:150', 'unique:utilisateur,email'],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first('email'));

            return self::FAILURE;
        }

        $passwordEnv = (string) $this->option('password-env');
        $password = (string) (env($passwordEnv) ?: '');
        if ($password === '') {
            $password = (string) $this->secret('Mot de passe administrateur (saisie cachée)');
        }
        if (strlen($password) < 12) {
            $this->error('Mot de passe trop court : 12 caractères minimum requis pour un compte administrateur.');

            return self::FAILURE;
        }

        $fullName = trim((string) ($this->option('name') ?: '')) ?: 'Administrateur QuestLearn';
        [$prenom, $nom] = array_pad(explode(' ', $fullName, 2), 2, '');
        if ($nom === '') {
            $nom = $prenom;
            $prenom = 'Admin';
        }

        $admin = Utilisateur::create([
            'nomUtilisateur' => $nom,
            'prenomUtilisateur' => $prenom,
            'email' => $email,
            'motDePasse' => $password,
            'role' => Utilisateur::ROLE_ADMIN,
            'statutUtilisateur' => 1,
        ]);

        $this->info('Administrateur créé : '.$admin->email.' (id '.$admin->idUtilisateur.')');

        return self::SUCCESS;
    }
}
