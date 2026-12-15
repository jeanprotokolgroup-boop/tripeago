<?php

namespace App\Http\Middleware;

use App\Services\JwtTokenService;
use App\Support\SessionSchemaEnsurer;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class VerifyTripeagoJwt
{
    public function __construct(private readonly JwtTokenService $jwt)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $authHeader = (string) $request->header('Authorization', '');
        $token = '';
        if (str_starts_with($authHeader, 'Bearer ')) {
            $token = trim(substr($authHeader, 7));
        }

        if ($token === '') {
            return response()->json([
                'error' => 'Autenticación requerida.',
                'code' => 'UNAUTHORIZED',
            ], 401);
        }

        $claims = $this->jwt->verifyUserToken($token);
        if (! $claims) {
            return response()->json([
                'error' => 'Token JWT inválido o expirado.',
                'code' => 'INVALID_TOKEN',
            ], 401);
        }

        SessionSchemaEnsurer::ensure();

        $sessionRow = DB::selectOne(
            'SELECT id, email, role, is_active, active_session_id,
                    CASE
                        WHEN active_session_expires_at IS NOT NULL AND active_session_expires_at > NOW()
                        THEN 1 ELSE 0
                    END AS session_not_expired
             FROM users
             WHERE id = ?
             LIMIT 1',
            [(string) $claims['sub']]
        );

        if (! $sessionRow || ! filter_var($sessionRow->is_active ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return response()->json([
                'error' => 'Tu cuenta se encuentra inactiva.',
                'code' => 'USER_INACTIVE',
            ], 401);
        }

        if (
            mb_strtolower((string) $sessionRow->email) !== mb_strtolower((string) ($claims['email'] ?? ''))
            || (string) $sessionRow->role !== (string) $claims['role']
        ) {
            return response()->json([
                'error' => 'La sesión no coincide con el correo y rol del usuario.',
                'code' => 'SESSION_MISMATCH',
            ], 401);
        }

        if (
            empty($sessionRow->active_session_id)
            || ! hash_equals((string) $sessionRow->active_session_id, (string) $claims['sid'])
            || ((int) ($sessionRow->session_not_expired ?? 0)) !== 1
        ) {
            return response()->json([
                'error' => 'Tu sesión ya no está activa o fue cerrada desde otro navegador/dispositivo. Inicia sesión nuevamente.',
                'code' => 'SESSION_REVOKED',
            ], 401);
        }

        $request->attributes->set('jwt_user', $claims);

        return $next($request);
    }
}
