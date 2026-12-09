<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * ServiceClients — Capa única de comunicación HTTP de Laravel hacia Auth (:8100), Node (:3001) y Python (:8001).
 * Regla arquitectónica: timeout estricto de 2 segundos en local (configurable en Render),
 * cabecera X-Internal-Key, sin acceso directo a PostgreSQL ni Redis.
 */
class ServiceClients
{
    public function authApi(?string $jwt = null, bool $internal = false): PendingRequest
    {
        $token = $jwt ?? session('jwt');
        $headers = ['Accept' => 'application/json'];
        if ($internal) {
            $headers['X-Internal-Key'] = (string) config('services.security.internal_key');
        }

        $timeout = (float) config('services.auth_api.timeout', 2.0);
        $connectTimeout = $timeout <= 2.0 ? 1.5 : min(5.0, $timeout);

        $client = Http::baseUrl((string) config('services.auth_api.url'))
            ->timeout($timeout)
            ->connectTimeout($connectTimeout)
            ->withHeaders($headers);

        return $token ? $client->withToken($token) : $client;
    }

    public function node(?string $jwt = null, bool $internal = false): PendingRequest
    {
        $token = $jwt ?? session('jwt');
        $headers = ['Accept' => 'application/json'];
        if ($internal) {
            $headers['X-Internal-Key'] = (string) config('services.security.internal_key');
        }

        $timeout = (float) config('services.node.timeout', 2.0);
        $connectTimeout = $timeout <= 2.0 ? 1.5 : min(5.0, $timeout);

        $client = Http::baseUrl((string) config('services.node.url'))
            ->timeout($timeout)
            ->connectTimeout($connectTimeout)
            ->withHeaders($headers);

        return $token ? $client->withToken($token) : $client;
    }

    public function python(?string $jwt = null, bool $internal = true): PendingRequest
    {
        $token = $jwt ?? session('jwt');
        $headers = ['Accept' => 'application/json'];
        if ($internal) {
            $headers['X-Internal-Key'] = (string) config('services.security.internal_key');
        }
        $tenantId = session('user.tenant_id');
        if ($tenantId) {
            $headers['X-Tenant-Id'] = (string) $tenantId;
        }

        $timeout = (float) config('services.python.timeout', 2.0);
        $connectTimeout = $timeout <= 2.0 ? 1.5 : min(5.0, $timeout);

        $client = Http::baseUrl((string) config('services.python.url'))
            ->timeout($timeout)
            ->connectTimeout($connectTimeout)
            ->withHeaders($headers);

        return $token ? $client->withToken($token) : $client;
    }

    /**
     * Ejecuta múltiples llamadas HTTP a Node y/o Python EN PARALELO (curl_multi via Http::pool)
     * para reducir drásticamente la latencia total de las vistas con varios widgets.
     *
     * @param  array<string, array{service?:string, method?:string, path:string, data?:array, internal?:bool, auth?:bool}>  $requests
     * @return array<string, ?Response>
     */
    public function parallel(array $requests, ?string $jwt = null): array
    {
        if ($requests === []) {
            return [];
        }

        $token = $jwt ?? session('jwt');
        $tenantId = session('user.tenant_id');
        $internalKey = (string) config('services.security.internal_key');
        $nodeUrl = (string) config('services.node.url');
        $pythonUrl = (string) config('services.python.url');
        $authUrl = (string) config('services.auth_api.url');
        $nodeTimeout = (float) config('services.node.timeout', 2.0);
        $pythonTimeout = (float) config('services.python.timeout', 2.0);
        $authTimeout = (float) config('services.auth_api.timeout', 2.0);

        $raw = Http::pool(function (Pool $pool) use (
            $requests,
            $token,
            $tenantId,
            $internalKey,
            $nodeUrl,
            $pythonUrl,
            $authUrl,
            $nodeTimeout,
            $pythonTimeout,
            $authTimeout
        ) {
            $calls = [];
            foreach ($requests as $key => $spec) {
                $service = (string) ($spec['service'] ?? 'node');
                $isPython = $service === 'python';
                $baseUrl = match ($service) {
                    'python' => $pythonUrl,
                    'auth' => $authUrl,
                    default => $nodeUrl,
                };
                $timeout = match ($service) {
                    'python' => $pythonTimeout,
                    'auth' => $authTimeout,
                    default => $nodeTimeout,
                };
                $connectTimeout = $timeout <= 2.0 ? 1.5 : min(5.0, $timeout);
                $headers = ['Accept' => 'application/json'];

                if ($spec['internal'] ?? $isPython) {
                    $headers['X-Internal-Key'] = $internalKey;
                }
                if ($isPython && $tenantId) {
                    $headers['X-Tenant-Id'] = (string) $tenantId;
                }

                $pending = $pool->as((string) $key)
                    ->baseUrl($baseUrl)
                    ->timeout($timeout)
                    ->connectTimeout($connectTimeout)
                    ->withHeaders($headers);

                if ($token && ($spec['auth'] ?? true)) {
                    $pending = $pending->withToken($token);
                }

                $method = strtolower((string) ($spec['method'] ?? 'get'));
                $path = (string) ($spec['path'] ?? '/');
                $data = $spec['data'] ?? [];

                $calls[] = $method === 'post'
                    ? $pending->post($path, $data)
                    : $pending->get($path, $data);
            }

            return $calls;
        });

        $results = [];
        foreach ($requests as $key => $_) {
            $item = $raw[$key] ?? null;
            $results[$key] = ($item instanceof Response && $item->successful()) ? $item : null;
        }

        return $results;
    }

    /**
     * Obtiene la tasa BCV desde Python y la cachea 5 minutos en caché local de archivo
     * para evitar un viaje HTTP extra en cada vista.
     */
    public function getCachedBcvRate(): float
    {
        $cached = Cache::get('tripeago_bcv_rate');
        if (is_numeric($cached) && (float) $cached > 0) {
            return (float) $cached;
        }

        try {
            $resp = $this->python()->get('/fares/rate');
            if ($resp->successful()) {
                $rate = (float) ($resp->json('rate') ?? 47.00);
                if ($rate > 0) {
                    Cache::put('tripeago_bcv_rate', $rate, now()->addMinutes(5));
                    return $rate;
                }
            }
        } catch (\Throwable) {
            // fallback tasa BCV
        }

        return 47.00;
    }

    /**
     * Solicita a Node un token de socket efímero (5 min) para que el navegador
     * se conecte directo por WSS sin exponer nunca el JWT de sesión.
     */
    public function fetchSocketToken(): ?string
    {
        try {
            $resp = $this->authApi()->post('/api/auth/socket-token');
            if ($resp->successful()) {
                return $resp->json('socket_token');
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    public static function extractError(?Response $response, string $fallback = 'Servicio temporalmente no disponible'): string
    {
        if (!$response) {
            return $fallback;
        }
        $json = $response->json();
        if (is_array($json)) {
            return (string) ($json['error'] ?? $json['detail'] ?? $json['message'] ?? $fallback);
        }
        return $fallback;
    }
}
