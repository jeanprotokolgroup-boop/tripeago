<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'rate_limits' => [
        'api_per_minute' => (int) env('API_RATE_LIMIT_PER_MINUTE', 120),
    ],

    'auth_api' => [
        'url' => env('AUTH_API_URL', 'http://127.0.0.1:8100'),
    ],

    'tripeago' => [
        'jwt_secret' => env('JWT_SECRET', 'tripeago-dev-jwt-secret-change-in-production-32b'),
        'jwt_ttl_seconds' => (int) env('JWT_TTL_SECONDS', 28800),
        'socket_token_secret' => env('SOCKET_TOKEN_SECRET', env('JWT_SECRET', 'tripeago-dev-socket-secret-change-in-prod-32b')),
        'socket_token_ttl_seconds' => (int) env('SOCKET_TOKEN_TTL_SECONDS', 3600),
        'internal_key' => env('INTERNAL_SERVICE_KEY', env('NODE_INTERNAL_KEY', 'tripeago-internal-dev-key')),
        'default_tenant_id' => env('DEFAULT_TENANT_ID', '11111111-1111-1111-1111-111111111111'),
        'default_tenant_slug' => env('DEFAULT_TENANT_SLUG', 'tripeago-ve'),
        'login_max_attempts' => (int) env('LOGIN_MAX_ATTEMPTS', 8),
        'login_lock_ttl_seconds' => (int) env('LOGIN_LOCK_TTL_SECONDS', 60),
    ],

];
