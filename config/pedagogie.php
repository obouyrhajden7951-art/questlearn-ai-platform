<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Paramètres de gestion des ressources pédagogiques
    |--------------------------------------------------------------------------
    */
    'ressources' => [
        // Taille maximale autorisée en Ko (défaut : 20480 Ko = 20 Mo)
        'max_file_size_kb' => env('RESSOURCE_MAX_FILE_SIZE_KB', 20480),

        // Répertoire de stockage sous le disque configuré
        'storage_path' => 'ressources_pedagogiques',

        // Mappings des types vers extensions autorisées pour validation
        'types' => [
            'PDF' => ['pdf'],
            'VIDEO' => ['mp4', 'mov', 'avi', 'webm', 'mkv'],
            'IMAGE' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'],
            'SCHEMA' => ['png', 'jpg', 'jpeg', 'svg', 'drawio', 'json', 'xml', 'pdf'],
            'AUTRE' => ['txt', 'zip', 'docx', 'xlsx', 'pptx', 'csv', 'md', 'tar', 'gz'],
        ],
    ],
];
