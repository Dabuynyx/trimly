<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Http\Request;

class TenantDomainService
{
    /**
     * Cache for resolved tenant on the current request.
     */
    protected static ?Tenant $resolvedTenant = null;
    protected static bool $resolved = false;

    /**
     * Standard platform hosts for Trimly.
     */
    public const DEFAULT_PLATFORM_HOSTS = [
        'localhost',
        '127.0.0.1',
        '::1',
        '[::1]',
        'trimly.test',
        'trimly.app',
    ];

    /**
     * Normalize the request host (strip port, trim, lowercase).
     */
    public static function normalizeHost(Request $request): string
    {
        $host = (string) ($request->server('HTTP_HOST') ?: $request->getHost());
        $host = preg_replace('/:\d+$/', '', trim($host));

        return strtolower($host);
    }

    /**
     * Determine if a given host is a platform/workplace host.
     */
    public static function isPlatformHost(string $host): bool
    {
        if (in_array($host, self::DEFAULT_PLATFORM_HOSTS, true)) {
            return true;
        }

        $appUrlHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if ($appUrlHost && strtolower($appUrlHost) === $host) {
            return true;
        }

        return false;
    }

    /**
     * Resolve the active Tenant for the current request host, if it is a customer domain.
     */
    public static function resolveTenantFromHost(?Request $request = null): ?Tenant
    {
        $request = $request ?: request();
        if (! $request) {
            return null;
        }

        if ($request->attributes->has('_trimly_domain_tenant')) {
            return $request->attributes->get('_trimly_domain_tenant');
        }

        $host = static::normalizeHost($request);

        if (empty($host) || static::isPlatformHost($host)) {
            $request->attributes->set('_trimly_domain_tenant', null);

            return null;
        }

        $tenant = Tenant::query()
            ->where('domain', $host)
            ->where('status', 'active')
            ->where('is_active', true)
            ->first();

        $request->attributes->set('_trimly_domain_tenant', $tenant);

        return $tenant;
    }

    /**
     * Determine if the incoming request is arriving on a customer custom domain.
     */
    public static function isCustomerDomain(?Request $request = null): bool
    {
        return static::resolveTenantFromHost($request) !== null;
    }

    /**
     * Get the base URL for the platform / workplace.
     * Uses the active request host if on a platform host; otherwise falls back to config('app.url').
     */
    public static function platformBaseUrl(?Request $request = null): string
    {
        $request = $request ?: request();
        if ($request) {
            $host = static::normalizeHost($request);
            if (static::isPlatformHost($host)) {
                return rtrim($request->schemeAndHttpHost(), '/');
            }
        }

        $appUrl = (string) config('app.url', 'http://localhost');
        return rtrim($appUrl, '/');
    }

    /**
     * Generate an absolute URL pointing strictly to the workplace on a platform host.
     */
    public static function workspaceUrl(string $path = '/workspace/dashboard', ?Request $request = null): string
    {
        $base = static::platformBaseUrl($request);
        $path = '/' . ltrim($path, '/');

        return $base . $path;
    }

    /**
     * Reset the cached resolution (primarily for testing environment).
     */
    public static function reset(?Request $request = null): void
    {
        $request = $request ?: request();
        if ($request) {
            $request->attributes->remove('_trimly_domain_tenant');
        }
    }
}
