<?php

$normalizeServiceUrl = static function (?string $raw, string $fallback, bool $preferHttps = false): string {
    $value = rtrim(trim((string) ($raw ?: $fallback)), '/');
    if ($value === '') {
        return $fallback;
    }
    if (preg_match('/^https?:\/\//i', $value) === 1) {
        return $value;
    }
    $useHttp = !$preferHttps && str_contains($value, ':') && !str_contains($value, '.onrender.com');
    return ($useHttp ? 'http://' : 'https://') . $value;
};

return [
    'auth_api' => [
        'url' => $normalizeServiceUrl(env('AUTH_API_URL'), 'http://localhost:8100', false),
        'timeout' => (float) env('SERVICE_HTTP_TIMEOUT', 2.0),
    ],
    'node' => [
        'url' => $normalizeServiceUrl(env('NODE_API_URL'), 'http://localhost:3001', false),
        'public_ws_url' => $normalizeServiceUrl(env('NODE_PUBLIC_WS_URL'), 'http://localhost:3001', true),
        'timeout' => (float) env('SERVICE_HTTP_TIMEOUT', 2.0),
    ],
    'python' => [
        'url' => $normalizeServiceUrl(env('PYTHON_API_URL'), 'http://localhost:8001', false),
        'timeout' => (float) env('SERVICE_HTTP_TIMEOUT', 2.0),
    ],
    'security' => [
        'jwt_secret' => env('JWT_SECRET', 'tripeago_super_secret_jwt_key_change_me_2026_min_32_chars'),
        'internal_key' => env('INTERNAL_SERVICE_KEY', 'tripeago_internal_x_key_change_me_2026'),
    ],
    'tenant' => [
        'default_slug' => env('DEFAULT_TENANT_SLUG', 'tripeago-ve'),
    ],
];
