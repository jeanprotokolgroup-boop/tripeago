<?php

return [
    'name' => env('APP_NAME', 'TripeaGo'),
    'env' => env('APP_ENV', 'local'),
    'debug' => (bool) env('APP_DEBUG', true),
    'url' => env('APP_URL', 'http://localhost:8000'),
    'timezone' => env('TZ', 'America/Caracas'),
    'locale' => 'es',
    'fallback_locale' => 'es',
    'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY'),
    'maintenance' => ['driver' => 'file'],
];
