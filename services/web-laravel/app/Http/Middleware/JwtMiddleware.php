<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * JwtMiddleware — Verifica firma HS256, expiración y rol del JWT almacenado
 * únicamente en la sesión de servidor de Laravel (nunca expuesto al JS del navegador).
 */
class JwtMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $token = session('jwt');
        if (!is_string($token) || $token === '') {
            return $this->unauthorized($request, 'Inicia sesión para continuar.');
        }

        $claims = $this->verifyJwt($token);
        if (!$claims) {
            session()->forget(['jwt', 'user', 'driver_profile', 'vehicle']);
            return $this->unauthorized($request, 'Tu sesión expiró. Vuelve a iniciar sesión.');
        }

        if (!$this->roleGuard($claims, $roles)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'No tienes permisos para este recurso.'], 403);
            }
            return redirect()->route('dashboard')->with('error', 'No tienes permiso para acceder a esa sección.');
        }

        $request->attributes->set('jwt_claims', $claims);

        return $next($request);
    }

    public function roleGuard(array $claims, array $allowedRoles): bool
    {
        if (empty($allowedRoles)) {
            return true;
        }
        $userRole = (string) ($claims['role'] ?? '');
        return in_array($userRole, $allowedRoles, true);
    }

    private function verifyJwt(string $jwt): ?array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        $secret = (string) config('services.security.jwt_secret');
        $expectedSig = $this->base64UrlEncode(
            hash_hmac('sha256', "{$headerB64}.{$payloadB64}", $secret, true)
        );

        if (!hash_equals($expectedSig, $sigB64)) {
            return null;
        }

        $payloadJson = $this->base64UrlDecode($payloadB64);
        $claims = json_decode($payloadJson, true);
        if (!is_array($claims)) {
            return null;
        }

        if (empty($claims['sub']) || empty($claims['role']) || empty($claims['tenant_id'])) {
            return null;
        }

        if (isset($claims['exp']) && time() >= (int) $claims['exp']) {
            return null;
        }

        return $claims;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return (string) base64_decode(strtr($data, '-_', '+/'));
    }

    private function unauthorized(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['error' => $message], 401);
        }
        return redirect()->route('login')->with('error', $message);
    }
}
