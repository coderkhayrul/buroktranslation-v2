<?php

declare(strict_types=1);

return [
    // First admin account, created by SuperAdminSeeder. Leave blank in production after first deploy.
    'super_admin' => [
        'name' => env('SEED_SUPER_ADMIN_NAME', 'Super Admin'),
        'email' => env('SEED_SUPER_ADMIN_EMAIL'),
        'password' => env('SEED_SUPER_ADMIN_PASSWORD'),
    ],
];
