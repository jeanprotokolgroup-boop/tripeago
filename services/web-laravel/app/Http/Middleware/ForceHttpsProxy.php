<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fuerza generación de URLs HTTPS (assets @vite, formularios, redirecciones)
 * cuando la aplicación corre detrás de un proxy TLS como Render.
 */
class ForceHttpsProxy
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->isSecure()
            || strtolower((string) $request->header('X-Forwarded-Proto', '')) === 'https'
            || config('app.env') === 'production'
        ) {
            URL::forceScheme('https');
        }

        return $next($request);
    }
}
