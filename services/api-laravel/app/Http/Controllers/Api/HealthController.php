<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\SessionSchemaEnsurer;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('SELECT 1 AS ok');
            SessionSchemaEnsurer::ensure();

            return response()->json([
                'service' => 'tripeago-api-laravel',
                'status' => 'ok',
                'postgres' => 'connected',
                'database' => 'connected',
                'php' => PHP_VERSION,
                'timestamp' => now()->toIso8601String(),
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'service' => 'tripeago-api-laravel',
                'status' => 'degraded',
                'postgres' => 'error',
                'database' => 'error',
                'error' => $e->getMessage(),
                'timestamp' => now()->toIso8601String(),
            ], 503);
        }
    }
}
