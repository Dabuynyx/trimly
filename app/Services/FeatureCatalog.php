<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\TenantFeature;
use Illuminate\Support\Carbon;

class FeatureCatalog
{
    public const FEATURES = [
        'branches' => [
            'key' => 'branches',
            'name' => 'Branches',
            'description' => 'Multi-location management and branch-specific operations',
            'scope' => 'Tenant',
            'default' => true,
        ],
        'customers' => [
            'key' => 'customers',
            'name' => 'Customers',
            'description' => 'Customer profiles, history, notes, and contact management',
            'scope' => 'Tenant',
            'default' => true,
        ],
        'services' => [
            'key' => 'services',
            'name' => 'Services',
            'description' => 'Service catalog, categories, pricing, and duration setup',
            'scope' => 'Tenant',
            'default' => true,
        ],
        'staff' => [
            'key' => 'staff',
            'name' => 'Staff',
            'description' => 'Staff profiles, schedules, working hours, and commissions',
            'scope' => 'Tenant',
            'default' => true,
        ],
        'appointments' => [
            'key' => 'appointments',
            'name' => 'Appointments',
            'description' => 'Calendar booking, appointment scheduling, and calendar views',
            'scope' => 'Tenant',
            'default' => true,
        ],
        'online_booking' => [
            'key' => 'online_booking',
            'name' => 'Online Booking',
            'description' => 'Public booking portal for customers to book services online',
            'scope' => 'Tenant',
            'default' => true,
        ],
        'payments' => [
            'key' => 'payments',
            'name' => 'Payments',
            'description' => 'Payment processing, transactions, invoices, and payment tracking',
            'scope' => 'Tenant',
            'default' => true,
        ],
        'reports' => [
            'key' => 'reports',
            'name' => 'Reports',
            'description' => 'Business analytics, performance metrics, and financial reporting',
            'scope' => 'Tenant',
            'default' => true,
        ],
        'website' => [
            'key' => 'website',
            'name' => 'Website',
            'description' => 'Tenant public website builder and customizable brand landing page',
            'scope' => 'Tenant',
            'default' => true,
        ],
        'notifications' => [
            'key' => 'notifications',
            'name' => 'Notifications',
            'description' => 'Automated email and SMS reminders and notifications',
            'scope' => 'Tenant',
            'default' => true,
        ],
    ];

    public static function all(): array
    {
        return self::FEATURES;
    }

    public static function keys(): array
    {
        return array_keys(self::FEATURES);
    }

    public static function names(): array
    {
        return array_combine(
            array_keys(self::FEATURES),
            array_column(self::FEATURES, 'name')
        );
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::FEATURES);
    }

    public static function get(string $key): ?array
    {
        return self::FEATURES[$key] ?? null;
    }

    public static function isDefaultEnabled(string $key): bool
    {
        if (! self::has($key)) {
            return false;
        }

        $setting = root_setting('feature_default_' . $key, null);
        if ($setting !== null) {
            return filter_var($setting, FILTER_VALIDATE_BOOLEAN);
        }

        return self::FEATURES[$key]['default'] ?? true;
    }

    public static function setDefault(string $key, bool $enabled): void
    {
        if (! self::has($key)) {
            throw new \InvalidArgumentException("Unknown feature: {$key}");
        }

        set_root_setting('feature_default_' . $key, $enabled ? '1' : '0');
    }

    public static function getDefaults(): array
    {
        $defaults = [];
        foreach (self::keys() as $key) {
            $defaults[$key] = self::isDefaultEnabled($key);
        }

        return $defaults;
    }

    public static function enabledDefaultKeys(): array
    {
        return array_keys(array_filter(self::getDefaults()));
    }

    public static function validationRule(): string
    {
        return 'in:' . implode(',', self::keys());
    }

    public static function getAdoptionStats(string $key): array
    {
        $totalTenants = Tenant::count();

        if ($totalTenants === 0) {
            return [
                'total' => 0,
                'enabled' => 0,
                'disabled' => 0,
                'percentage' => 0,
            ];
        }

        $enabledCount = TenantFeature::where('feature', $key)
            ->where('enabled', true)
            ->count();

        $disabledCount = $totalTenants - $enabledCount;
        $percentage = (int) round(($enabledCount / $totalTenants) * 100);

        return [
            'total' => $totalTenants,
            'enabled' => $enabledCount,
            'disabled' => $disabledCount,
            'percentage' => $percentage,
        ];
    }

    public static function getLastAuditInfo(string $key): array
    {
        // Query audit log specifically for this feature
        $audit = AuditLog::with('user')
            ->where(function ($q) use ($key) {
                $q->where('event', 'like', '%feature%')
                  ->orWhere('category', 'platform_administration')
                  ->orWhere('category', 'settings_and_configuration');
            })
            ->where(function ($q) use ($key) {
                $q->where('metadata', 'like', '%"feature":"' . $key . '"%')
                  ->orWhere('metadata', 'like', '%"feature": "' . $key . '"%')
                  ->orWhere('metadata', 'like', '%"' . $key . '"%');
            })
            ->latest()
            ->first();

        if ($audit) {
            $actor = $audit->user?->name ?? $audit->user?->email ?? 'Platform Admin';
            return [
                'at' => $audit->created_at,
                'by' => $actor,
                'audit' => $audit,
            ];
        }

        // Fallback to latest tenant feature update
        $latestFeature = TenantFeature::where('feature', $key)
            ->latest('updated_at')
            ->first();

        if ($latestFeature && $latestFeature->updated_at) {
            return [
                'at' => $latestFeature->updated_at,
                'by' => 'System / Tenant',
                'audit' => null,
            ];
        }

        return [
            'at' => null,
            'by' => 'Default Configuration',
            'audit' => null,
        ];
    }

    public static function getDashboardSummary(): array
    {
        $totalFeatures = count(self::FEATURES);
        $defaults = self::getDefaults();
        $defaultsEnabled = count(array_filter($defaults));
        $defaultsDisabled = $totalFeatures - $defaultsEnabled;
        $totalTenants = Tenant::count();

        $adoptionSum = 0;
        foreach (self::keys() as $key) {
            $stats = self::getAdoptionStats($key);
            $adoptionSum += $stats['percentage'];
        }
        $averageAdoption = $totalFeatures > 0 ? (int) round($adoptionSum / $totalFeatures) : 0;

        return [
            'total_features' => $totalFeatures,
            'defaults_enabled' => $defaultsEnabled,
            'defaults_disabled' => $defaultsDisabled,
            'total_tenants' => $totalTenants,
            'average_adoption' => $averageAdoption,
        ];
    }
}
