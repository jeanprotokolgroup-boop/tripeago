<?php

$consumerOrigin = (string) env('CONSUMER_ORIGIN', 'http://127.0.0.1:8101');
$consumerHost = parse_url($consumerOrigin, PHP_URL_HOST) ?: $consumerOrigin;

return [
    'default' => env('REVERB_SERVER', 'reverb'),
    'servers' => [
        'reverb' => [
            'host' => env('REVERB_SERVER_HOST', '127.0.0.1'),
            'port' => env('REVERB_SERVER_PORT', 8085),
            'path' => env('REVERB_SERVER_PATH', ''),
            'hostname' => env('REVERB_HOST', '127.0.0.1'),
            'options' => ['tls' => []],
            'max_request_size' => 10000,
            'scaling' => [
                'enabled' => false,
                'channel' => 'reverb',
                'server' => ['url' => env('REDIS_URL')],
            ],
            'pulse_ingest_interval' => 15,
            'telescope_ingest_interval' => 15,
        ],
    ],
    'apps' => [
        'provider' => 'config',
        'apps' => [
            [
                'key' => env('REVERB_APP_KEY'),
                'secret' => env('REVERB_APP_SECRET'),
                'app_id' => env('REVERB_APP_ID'),
                'options' => [
                    'host' => env('REVERB_HOST', '127.0.0.1'),
                    'port' => env('REVERB_PORT', 8085),
                    'scheme' => env('REVERB_SCHEME', 'http'),
                    'useTLS' => env('REVERB_SCHEME', 'http') === 'https',
                ],
                'allowed_origins' => [$consumerHost],
                'ping_interval' => 60,
                'activity_timeout' => 30,
                'max_connections' => 100,
                'max_message_size' => 10000,
                'max_channels_per_connection' => 100,
                'accept_client_events_from' => 'members',
                'rate_limiting' => [
                    'enabled' => true,
                    'max_attempts' => 60,
                    'decay_seconds' => 60,
                    'terminate_on_limit' => true,
                ],
            ],
        ],
    ],
];
