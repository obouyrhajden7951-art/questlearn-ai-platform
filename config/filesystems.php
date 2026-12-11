<?php

use App\Support\ResourceStorageDisk;

return [
    'default' => ResourceStorageDisk::select(
        env('APP_ENV'),
        env('QUESTLEARN_E2E'),
        env('FILESYSTEM_DISK', 'local'),
    ),

    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
        ],

        'e2e' => [
            'driver' => 'local',
            'root' => storage_path('app/e2e'),
            'throw' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
        ],
    ],
];
