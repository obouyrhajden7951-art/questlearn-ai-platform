<?php

/**
 * Exécute ChatbotDemoSeeder sans dépendre de l'autoload Database\Seeders
 * (absent du composer.json de ce projet).
 *
 * Usage : php scripts/seed-chatbot-demo.php
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

require __DIR__.'/../database/seeders/ChatbotDemoSeeder.php';

(new Database\Seeders\ChatbotDemoSeeder)->run();

echo "Comptes démo chatbot créés/mis à jour (admin id=1, étudiant id=2).\n";
