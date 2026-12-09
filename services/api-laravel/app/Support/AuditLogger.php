<?php

namespace App\Support;

use App\Models\AuditEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuditLogger
{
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

        try {
            AuditEvent::query()->create([
                'actor_id' => $actorId ?? $request->user()?->getAuthIdentifier(),
                'action' => $action,
                'resource_type' => $resourceType,
                'resource_id' => (string) $resourceId,
                'request_id' => $request->attributes->get('request_id') ?? (string) Str::uuid(),
                'outcome' => $outcome,
                'ip_digest' => $digest,
                'occurred_at' => now(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::info('audit.event', [
                'actor_id' => $actorId ?? $request->attributes->get('jwt_user')['sub'] ?? null,
                'action' => $action,
                'resource_type' => $resourceType,
                'resource_id' => (string) $resourceId,
                'request_id' => $request->attributes->get('request_id') ?? (string) Str::uuid(),
                'outcome' => $outcome,
                'ip_digest' => $digest,
                'fallback_reason' => $e->getMessage(),
            ]);
        }
    }
}
