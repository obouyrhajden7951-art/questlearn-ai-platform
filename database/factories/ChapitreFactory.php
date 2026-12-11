<?php

namespace Database\Factories;

use App\Models\Chapitre;
use App\Models\Cours;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Chapitre>
 */
class ChapitreFactory extends Factory
{
    protected $model = Chapitre::class;

    public function definition(): array
    {
        return [
            'idCours' => Cours::factory(),
            'titreChapitre' => 'Chapitre de test',
            'descriptionChapitre' => 'Description générée par ChapitreFactory.',
            'ordreChapitre' => 1,
        ];
    }
}
