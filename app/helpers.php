<?php

use App\Models\RootSetting;
use App\Models\Setting;

if (! function_exists('tenant_setting')) {
    function tenant_setting(string $key, mixed $default = null): mixed
    {
        $user = auth()->user();

        if (! $user || ! $user->tenant_id) {
            return $default;
        }

        $tenant = $user->tenant ?? \App\Models\Tenant::find($user->tenant_id);

        return $tenant?->getSetting($key, $default) ?? $default;
    }
}

if (! function_exists('root_setting')) {
    function root_setting(string $key, mixed $default = null): mixed
    {
        $setting = RootSetting::query()
            ->where('key', $key)
            ->first();

        return $setting?->value ?? $default;
    }
}

if (! function_exists('set_root_setting')) {
    function set_root_setting(string $key, mixed $value): void
    {
        RootSetting::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}

if (! function_exists('hex_to_rgb')) {
    function hex_to_rgb(string $hex, string $default = '0, 0, 0'): string
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        if (strlen($hex) !== 6 || ! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return $default;
        }

        return hexdec(substr($hex, 0, 2)) . ', ' . hexdec(substr($hex, 2, 2)) . ', ' . hexdec(substr($hex, 4, 2));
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
