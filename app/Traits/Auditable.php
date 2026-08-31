<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Http\Request;

trait Auditable
{
    protected function logAudit(string $event, ?object $model = null, array $metadata = []): void
    {
        $user = auth()->user();

        AuditLog::create([
            'tenant_id' => $user?->tenant_id,
            'user_id' => $user?->id,
            'event' => $event,
            'auditable_type' => $model ? get_class($model) : null,
            'auditable_id' => $model?->id,
            'metadata' => $metadata,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent() ?? '',
        ]);
    }
}
