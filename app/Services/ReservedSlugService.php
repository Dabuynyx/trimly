<?php

namespace App\Services;

class ReservedSlugService
{
    public const RESERVED_SLUGS = [
        'login',
        'register',
        'dashboard',
        'booking',
        'settings',
        'staff',
        'branches',
        'services',
        'customers',
        'appointments',
        'reports',
        'shop',
        'trimly-root',
        'up',
        'logout',
        'forgot-password',
        'reset-password',
        'api',
        'admin',
        'home',
        'auth',
        'audit',
        'payments',
        'availability',
        'maintenance-check',
        'live-status',
        'health',
        'vault',
        'backups',
        'notifications',
        'account',
        'portal',
    ];

    public static function all(): array
    {
        return self::RESERVED_SLUGS;
    }

    public static function isReserved(?string $slug): bool
    {
        if ($slug === null || trim($slug) === '') {
            return false;
        }

        return in_array(strtolower(trim($slug)), self::RESERVED_SLUGS, true);
    }
}
