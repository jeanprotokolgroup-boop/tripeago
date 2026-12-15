<?php

namespace App\Http\Middleware;

use App\Services\ServiceClients;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * JwtMiddleware — Verifica firma HS256, expiración, sesión única activa y rol del JWT
 * almacenado únicamente en la sesión de servidor de Laravel (nunca expuesto al JS del navegador).
 */
class JwtMiddleware
{
    public function __construct(private readonly ServiceClients $clients) {}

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

        $skipUpfrontCheck = $request->routeIs('dashboard')
            || (
                $request->isMethod('GET')
                && session('jwt_session_checked_sid') === $claims['sid']
                && (time() - (int) session('jwt_session_checked_at', 0)) < 10
            );

        if (! $skipUpfrontCheck) {
            try {
                $checkTimeout = min(4.0, max(2.0, (float) config('services.auth_api.timeout', 2.0)));
                $sessionResp = $this->clients->authApi($token)
                    ->timeout($checkTimeout)
                    ->get('/api/auth/session');

                if ($sessionResp->status() === 401) {
                    $msg = ServiceClients::extractError(
                        $sessionResp,
                        'Tu sesión fue cerrada porque se inició sesión en otro navegador o dispositivo.'
                    );
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                    return $this->unauthorized($request, $msg);
                }

                if ($sessionResp->successful()) {
                    session([
                        'jwt_session_checked_sid' => $claims['sid'],
                        'jwt_session_checked_at' => time(),
                    ]);
                }
            } catch (\Throwable) {
                // Si auth-api sufre un micro-corte de red, las APIs Node/Python validan el sid en PostgreSQL.
            }
        }

        $request->attributes->set('jwt_claims', $claims);

        $response = $next($request);

        $revokedMsg = $request->attributes->get('tripeago_session_revoked_msg');
        if (is_string($revokedMsg) && $revokedMsg !== '') {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return $this->unauthorized($request, $revokedMsg);
        }

        return $response;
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

        if (empty($claims['sub']) || empty($claims['role']) || empty($claims['sid'])) {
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
