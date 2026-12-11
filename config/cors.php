<?php

/*
|--------------------------------------------------------------------------
| Cross-Origin Resource Sharing (CORS) — politique par environnement
|--------------------------------------------------------------------------
| S1 : plus jamais de wildcard.
| - Production/staging : définir CORS_ALLOWED_ORIGINS dans .env
|   (liste séparée par des virgules, ex. https://app.example.com).
|   Si la variable est absente, AUCUNE origine cross-origin n'est autorisée
|   (l'API est alors servie en same-origin derrière le reverse proxy, cas nominal).
| - Développement local : origines Vite locales par défaut.
| - Tests : CORS_ALLOWED_ORIGINS définit l'origine autorisée de test.
| CORS_SUPPORTS_CREDENTIALS ne doit rester à true que si l'auth passe par
| cookie ; avec Bearer tokens il doit rester false. Par construction,
| '*' est retiré de la liste dès que les credentials sont activés.
*/

$envOrigins = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))
)));

$supportsCredentials = filter_var(env('CORS_SUPPORTS_CREDENTIALS', false), FILTER_VALIDATE_BOOLEAN);

if ($supportsCredentials) {
    $envOrigins = array_values(array_diff($envOrigins, ['*']));
}

$localOrigins = [
    'http://localhost:5173',
    'http://127.0.0.1:5173',
    'http://localhost:5174',
    'http://127.0.0.1:5174',
];

$isLocal = env('APP_ENV', 'production') === 'local';

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $envOrigins !== [] ? $envOrigins : ($isLocal ? $localOrigins : []),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => $supportsCredentials,
];
