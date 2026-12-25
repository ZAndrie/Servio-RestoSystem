<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie', 'storage/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map(
        static fn (string $origin): string => rtrim(trim($origin), '/'),
        explode(',', (string) (env('CORS_ALLOWED_ORIGINS') ?: env('FRONTEND_URL', 'http://localhost:5173')))
    ))),

    'allowed_origins_patterns' => filter_var(
        env('CORS_ALLOW_LAN', env('APP_ENV', 'production') !== 'production'),
        FILTER_VALIDATE_BOOLEAN
    )
        ? [
            '#^https?://(localhost|127\.0\.0\.1|192\.168\.\d{1,3}\.\d{1,3}|10\.\d{1,3}\.\d{1,3}\.\d{1,3}|172\.(1[6-9]|2\d|3[0-1])\.\d{1,3}\.\d{1,3})(:\d+)?$#',
        ]
        : [],

    'allowed_headers' => [
        'Accept',
        'Authorization',
        'Content-Type',
        'Idempotency-Key',
        'X-Branch-Id',
        'X-Requested-With',
    ],

    'exposed_headers' => [
        'Retry-After',
        'X-Idempotent-Replay',
    ],

    'max_age' => 3600,

    'supports_credentials' => false,

];
