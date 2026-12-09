<?php

namespace App\Http\Middleware;

use App\Services\JwtTokenService;
use Closure;
use Illuminate\Http\Request;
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

        $request->attributes->set('jwt_user', $claims);
        $request->attributes->set('tenant_id', (string) $claims['tenant_id']);

        return $next($request);
    }
}
