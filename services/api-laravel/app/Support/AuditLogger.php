<?php

namespace App\Support;

use App\Models\AuditEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AuditLogger
{
    private static ?bool $auditTableExists = null;

    private static function hasAuditTable(): bool
    {
        if (self::$auditTableExists !== null) {
            return self::$auditTableExists;
        }

        try {
            $cached = Cache::get('tripeago:has_audit_events_table');
            if (is_bool($cached)) {
                self::$auditTableExists = $cached;
                return $cached;
            }
        } catch (\Throwable) {
        }

        try {
            $row = DB::selectOne(
                "SELECT 1 AS ok
                 FROM information_schema.tables
                 WHERE table_schema = 'public' AND table_name = 'audit_events'
                 LIMIT 1"
            );
            $exists = $row !== null;
        } catch (\Throwable) {
            $exists = false;
        }

        self::$auditTableExists = $exists;
        try {
            Cache::put('tripeago:has_audit_events_table', $exists, now()->addHours(12));
        } catch (\Throwable) {
        }

        return $exists;
    }

    public function record(
        Request $request,
        string $action,
        string $resourceType,
        string|int $resourceId,
        string $outcome = 'success',
        string|int|null $actorId = null,
    ): void {
        $ip = $request->ip();
        $key = (string) config('app.key');
        $digest = $ip && $key !== '' ? hash_hmac('sha256', $ip, $key) : null;
        $resolvedActor = $actorId ?? $request->user()?->getAuthIdentifier() ?? $request->attributes->get('jwt_user')['sub'] ?? null;
        $requestId = $request->attributes->get('request_id') ?? (string) Str::uuid();

        if (! self::hasAuditTable()) {
            Log::info('audit.event', [
                'actor_id' => $resolvedActor,
                'action' => $action,
                'resource_type' => $resourceType,
                'resource_id' => (string) $resourceId,
                'request_id' => $requestId,
                'outcome' => $outcome,
                'ip_digest' => $digest,
            ]);
            return;
        }

        try {
            AuditEvent::query()->create([
                'actor_id' => $resolvedActor,
                'action' => $action,
                'resource_type' => $resourceType,
                'resource_id' => (string) $resourceId,
                'request_id' => $requestId,
                'outcome' => $outcome,
                'ip_digest' => $digest,
                'occurred_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::info('audit.event', [
                'actor_id' => $resolvedActor,
                'action' => $action,
                'resource_type' => $resourceType,
                'resource_id' => (string) $resourceId,
                'request_id' => $requestId,
                'outcome' => $outcome,
                'ip_digest' => $digest,
                'fallback_reason' => $e->getMessage(),
            ]);
        }
    }
}
