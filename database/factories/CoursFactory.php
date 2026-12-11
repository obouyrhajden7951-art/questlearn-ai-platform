<?php

namespace Database\Factories;

use App\Models\Cours;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Cours>
 */
class CoursFactory extends Factory
{
    protected $model = Cours::class;

    public function definition(): array
    {
        return [
            'idUtilisateurCreateur' => Utilisateur::factory()->admin(),
            'titreCours' => 'Cours de test '.Str::random(6),
            'descriptionCours' => 'Description générée par CoursFactory.',
            'statutCours' => Cours::STATUT_BROUILLON,
        ];
    }
}
