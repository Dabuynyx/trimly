<?php

use App\Models\Setting;

if (! function_exists('tenant_setting')) {
    function tenant_setting(string $key, mixed $default = null): mixed
    {
        $tenantId = auth()->user()?->tenant_id;

        if (! $tenantId) {
            return $default;
        }

        $setting = Setting::query()
            ->where('tenant_id', $tenantId)
            ->where('key', $key)
            ->first();

        return $setting?->value ?? $default;
    }
}

if (! function_exists('tenant_business_name')) {
    function tenant_business_name(): string
    {
        return tenant_setting('business_name', auth()->user()?->tenant?->name ?? 'Trimly');
    }
}

if (! function_exists('tenant_manager_label')) {
    function tenant_manager_label(): string
    {
        return tenant_setting('manager_label', 'Manager');
    }
}
