<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * ServiceClients — Capa única de comunicación HTTP de Laravel hacia Node (:3001) y Python (:8001).
 * Regla arquitectónica: timeout estricto de 2 segundos, cabecera X-Internal-Key,
 * sin acceso directo a PostgreSQL ni Redis.
 */
class ServiceClients
{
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
     * Solicita a Node un token de socket efímero (5 min) para que el navegador
     * se conecte directo por WSS sin exponer nunca el JWT de sesión.
     */
    public function fetchSocketToken(): ?string
    {
        try {
            $resp = $this->node()->post('/api/auth/socket-token');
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
