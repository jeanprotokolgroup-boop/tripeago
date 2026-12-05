<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Laravel NO se conecta a PostgreSQL ni a Redis.
    | La sesión del servidor (donde vive el JWT) se almacena en archivo local.
    |--------------------------------------------------------------------------
    */
    'driver' => env('SESSION_DRIVER', 'file'),
    'lifetime' => (int) env('SESSION_LIFETIME', 480),
    'expire_on_close' => false,
    'encrypt' => true,
    'files' => storage_path('framework/sessions'),
    'lottery' => [2, 100],
    'cookie' => env('SESSION_COOKIE', 'tripeago_session'),
    'path' => '/',
    'domain' => env('SESSION_DOMAIN'),
    'secure' => env('SESSION_SECURE_COOKIE', env('APP_ENV', 'local') === 'production'),
    'http_only' => true,
    'same_site' => 'lax',
];
