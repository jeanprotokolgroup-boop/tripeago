<?php

namespace App\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TripeagoTenantDb
{
    public function resolveTenant(?string $tenantSlug = null, ?string $tenantId = null): object
    {
        if ($tenantId !== null && Str::isUuid($tenantId)) {
            $tenant = DB::transaction(function () use ($tenantId) {
                DB::selectOne("SELECT set_config('app.tenant_id', ?, true)", [$tenantId]);

                return DB::selectOne(
                    'SELECT id, slug, name, is_active FROM tenants WHERE id = ? LIMIT 1',
                    [$tenantId]
                );
            });

            if (! $tenant || ! ($tenant->is_active ?? false)) {
                throw new HttpResponseException(response()->json([
                    'error' => "Tenant '{$tenantId}' no encontrado o inactivo.",
                    'code' => 'TENANT_NOT_FOUND',
                ], 404));
            }

            return $tenant;
        }

        $slug = trim((string) ($tenantSlug ?: config('services.tripeago.default_tenant_slug', 'tripeago-ve')));

        $tenant = DB::selectOne(
            'SELECT id, slug, name, is_active FROM resolve_tenant_by_slug(?)',
            [$slug]
        );

        if (! $tenant || ! ($tenant->is_active ?? false)) {
            throw new HttpResponseException(response()->json([
                'error' => "Tenant '{$slug}' no encontrado o inactivo.",
                'code' => 'TENANT_NOT_FOUND',
            ], 404));
        }

        return $tenant;
    }

    public function withTenant(string $tenantId, callable $callback): mixed
    {
        return DB::transaction(function () use ($tenantId, $callback) {
            DB::selectOne("SELECT set_config('app.tenant_id', ?, true)", [$tenantId]);

            return $callback();
        });
    }
}
