<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Http\Request;

trait Auditable
{
    protected function logAudit(string $event, ?object $model = null, array $metadata = [], ?string $category = null, ?string $severity = null): void
    {
        $user = auth()->user();

        AuditLog::create([
            'tenant_id' => $user?->tenant_id,
            'user_id' => $user?->id,
            'event' => $event,
            'category' => $category ?? $this->inferCategory($event),
            'severity' => $severity ?? $this->inferSeverity($event),
            'auditable_type' => $model ? get_class($model) : null,
            'auditable_id' => $model?->id,
            'metadata' => $metadata,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent() ?? '',
        ]);
    }

    private function inferCategory(string $event): string
    {
        return match (true) {
            str_starts_with($event, 'user_logged_in'),
            str_starts_with($event, 'user_logged_out'),
            str_starts_with($event, 'auth_') => 'authentication',

            str_starts_with($event, 'client_') => 'client_management',

            str_starts_with($event, 'root_'),
            str_starts_with($event, 'maintenance_') => 'platform_administration',

            str_starts_with($event, 'staff_') => 'user_management',

            str_starts_with($event, 'settings_'),
            str_starts_with($event, 'features_'),
            str_starts_with($event, 'business_hours_'),
            str_starts_with($event, 'website_') => 'settings_and_configuration',

            str_starts_with($event, 'customer_'),
            str_starts_with($event, 'service_'),
            str_starts_with($event, 'appointment_'),
            str_starts_with($event, 'payment_'),
            str_starts_with($event, 'branch_') => 'tenant_activity',

            str_starts_with($event, 'security_') => 'security_events',

            str_starts_with($event, 'system_') => 'system_events',

            default => 'data_changes',
        };
    }

    private function inferSeverity(string $event): string
    {
        return match (true) {
            // CRITICAL: suspensions and confirmed compromise
            str_contains($event, 'suspended') => 'critical',

            // HIGH: failed authentication, deactivation, and explicit security events
            str_contains($event, 'failed') => 'high',
            str_contains($event, 'deactivated') => 'high',
            str_starts_with($event, 'security_') => 'high',

            // WARNING: credential / password / sensitive configuration changes
            str_contains($event, 'password') => 'warning',
            str_contains($event, 'credential') => 'warning',
            str_starts_with($event, 'root_settings_') => 'warning',
            str_starts_with($event, 'maintenance_') => 'warning',

            default => 'info',
        };
    }
}
