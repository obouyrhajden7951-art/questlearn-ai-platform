<?php

namespace Database\Factories;

use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Utilisateur>
 *
 * Aucune dépendance Faker (absent des dépendances du projet) :
 * valeurs déterministes + e-mail unique via uniqid.
 */
class UtilisateurFactory extends Factory
{
    protected $model = Utilisateur::class;

    public function definition(): array
    {
        return [
            'nomUtilisateur' => 'Test',
            'prenomUtilisateur' => 'Utilisateur',
            'email' => 'user_'.Str::random(10).'@questlearn.test',
            'motDePasse' => 'Secret123',
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => Utilisateur::ROLE_ADMIN]);
    }
}
