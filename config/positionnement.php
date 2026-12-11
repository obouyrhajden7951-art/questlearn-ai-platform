<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Seuils d'évaluation du test de positionnement initial
    |--------------------------------------------------------------------------
    |
    | Ces pourcentages (de 0 à 100) permettent d'estimer le niveau de l'étudiant
    | selon la formule : (Points obtenus / Points possibles) * 100.
    |
    | - De 0% à debutant_max : DEBUTANT
    | - De (debutant_max + 0.01)% à intermediaire_max : INTERMEDIAIRE
    | - À partir de avance_min : AVANCE
    |
    */
    'seuils' => [
        'debutant_max' => 39.0,
        'intermediaire_max' => 69.0,
        'avance_min' => 70.0,
    ],
];
