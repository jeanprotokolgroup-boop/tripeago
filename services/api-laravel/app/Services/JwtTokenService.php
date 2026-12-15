<?php

namespace App\Services;

class JwtTokenService
{
    public function generateSessionId(): string
    {
        return bin2hex(random_bytes(24));
    }

    public function issueUserToken(array|object $user, ?string $sessionId = null, ?int $ttlSeconds = null): string
    {
        $u = (array) $user;
        $now = time();
        $ttl = max(60, (int) ($ttlSeconds ?? config('services.tripeago.jwt_ttl_seconds', 28800)));
        $secret = (string) config('services.tripeago.jwt_secret');
        $sid = ($sessionId !== null && trim($sessionId) !== '')
            ? trim($sessionId)
            : $this->generateSessionId();

        $payload = [
            'sub' => (string) ($u['id'] ?? ''),
            'role' => (string) ($u['role'] ?? 'passenger'),
            'email' => (string) ($u['email'] ?? ''),
            'full_name' => (string) ($u['full_name'] ?? ''),
            'sid' => $sid,
            'iat' => $now,
            'exp' => $now + $ttl,
        ];

        return $this->encode($payload, $secret);
    }

    public function verifyUserToken(string $token): ?array
    {
        $secret = (string) config('services.tripeago.jwt_secret');
        $payload = $this->decode($token, $secret);

        if (! $payload) {
            return null;
        }

        if (empty($payload['sub']) || empty($payload['role']) || empty($payload['sid'])) {
            return null;
        }

        return $payload;
    }

    public function issueSocketToken(array $claims): array
    {
        $now = time();
        $ttl = max(60, (int) config('services.tripeago.socket_token_ttl_seconds', 3600));
        $secret = (string) config('services.tripeago.socket_token_secret');

        $payload = [
            'sub' => (string) ($claims['sub'] ?? ''),
            'role' => (string) ($claims['role'] ?? 'passenger'),
            'email' => (string) ($claims['email'] ?? ''),
            'full_name' => (string) ($claims['full_name'] ?? ''),
            'sid' => (string) ($claims['sid'] ?? ''),
            'purpose' => 'wss',
            'iat' => $now,
            'exp' => $now + $ttl,
        ];

        return [
            'socket_token' => $this->encode($payload, $secret),
            'expires_in' => $ttl,
        ];
    }

    private function encode(array $payload, string $secret): string
    {
        $header = $this->b64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_UNESCAPED_SLASHES));
        $body = $this->b64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $signature = $this->b64UrlEncode(hash_hmac('sha256', "{$header}.{$body}", $secret, true));

        return "{$header}.{$body}.{$signature}";
    }

    private function decode(string $token, string $secret): ?array
    {
        $parts = explode('.', trim($token));
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        $header = json_decode($this->b64UrlDecode($headerB64), true);
        if (! is_array($header) || ($header['alg'] ?? null) !== 'HS256') {
            return null;
        }

        $expected = $this->b64UrlEncode(hash_hmac('sha256', "{$headerB64}.{$payloadB64}", $secret, true));
        if (! hash_equals($expected, $sigB64)) {
            return null;
        }

        $payload = json_decode($this->b64UrlDecode($payloadB64), true);
        if (! is_array($payload)) {
            return null;
        }

        if (isset($payload['exp']) && (int) $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }

    private function b64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function b64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($data, '-_', '+/')) ?: '';
    }
}
