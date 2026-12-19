<?php

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Utilisateur;
use Illuminate\Support\Facades\Hash;

$n = Utilisateur::query()
    ->where('email', 'etudiant.demo@questlearn.example')
    ->update([
        'motDePasse' => Hash::make('Etudiant123!'),
        'statutUtilisateur' => true,
    ]);

echo "$n compte(s) étudiant mis à jour.\n\n";

foreach (Utilisateur::query()->get(['idUtilisateur', 'email', 'role']) as $u) {
    echo $u->idUtilisateur.' | '.$u->email.' | '.$u->role."\n";
}