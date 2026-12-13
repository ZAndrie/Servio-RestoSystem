<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Environment-Driven System Admin (Super Admin) Bootstrap
    |--------------------------------------------------------------------------
    |
    | Store real credentials strictly in your untracked `.env` file—never in
    | source code or `.env.example`. When set, running `php artisan db:seed`
    | or `php artisan servio:ensure-system-admin` provisions this account.
    |
    */
    'system_admin' => [
        'name' => env('SYSTEM_ADMIN_NAME'),
        'email' => env('SYSTEM_ADMIN_EMAIL'),
        'password' => env('SYSTEM_ADMIN_PASSWORD'),
    ],
];
