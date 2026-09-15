<?php

namespace App\Http\Middleware;

use App\Services\MaintenanceModeService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var MaintenanceModeService $maintenanceService */
        $maintenanceService = app(MaintenanceModeService::class);
        $maintenanceService->checkAndProcessSchedule();

        // 1. Unconditional system health checks
        if ($request->is('maintenance-check') || $request->is('up')) {
            return $next($request);
        }

        // 2. ROOT user bypass: Authenticated root administrators always have full access
        $user = $request->user();
        if ($user && $user->role === 'root' && $user->tenant_id === null) {
            return $next($request);
        }

        // 3. ROOT Console route bypass (routes guarded by auth + platform.admin)
        if ($request->is('trimly-root') || $request->is('trimly-root/*')) {
            return $next($request);
        }

        // 4. Platform Authentication Endpoints (for root & platform staff login/logout)
        if ($request->is('login') || $request->is('login/*') || $request->is('logout')) {
            return $next($request);
        }

        // 5. Main domain home route (redirects to /login, safe if not a tenant custom domain)
        if ($request->is('/')) {
            $host = preg_replace('/:\d+$/', '', (string) ($request->server('HTTP_HOST') ?: $request->getHost()));
            $isCustomDomain = $host && ! in_array($host, ['localhost', '127.0.0.1', 'trimly.test', 'trimly.app'], true);
            if (! $isCustomDomain) {
                return $next($request);
            }
        }

        // 6. Customer Interface & Public Booking: blocked when customer interface / public booking is not accessible
        if ($this->isCustomerInterfaceRequest($request)) {
            if (! $maintenanceService->isPublicBookingAccessible()) {
                return $this->buildMaintenanceResponse($request, 'customer');
            }

            return $next($request);
        }

        // 7. Tenant Workspaces & General Platform: blocked when workspaces are not accessible
        if (! $maintenanceService->isWorkspacesAccessible()) {
            return $this->buildMaintenanceResponse($request, 'workspace');
        }

        return $next($request);
    }

    /**
     * Determine if the incoming request is for the customer interface or public tenant site.
     */
    protected function isCustomerInterfaceRequest(Request $request): bool
    {
        // 1. Booking routes: /booking and /booking/*
        if ($request->is('booking') || $request->is('booking/*')) {
            return true;
        }

        // 2. Customer portal routes: /portal and /portal/*
        if ($request->is('portal') || $request->is('portal/*')) {
            return true;
        }

        // 3. Public shop routes: /shop and /shop/*
        if ($request->is('shop') || $request->is('shop/*')) {
            return true;
        }

        // 4. Custom domain root website: / on tenant custom domain
        if ($request->is('/')) {
            $host = preg_replace('/:\d+$/', '', (string) ($request->server('HTTP_HOST') ?: $request->getHost()));
            if ($host && ! in_array($host, ['localhost', '127.0.0.1', 'trimly.test', 'trimly.app'], true)) {
                return true;
            }
        }

        // 5. Tenant website at root path: /{tenant} where {tenant} matches a single segment
        $segments = $request->segments();
        if (count($segments) === 1) {
            $slug = $segments[0];
            $reserved = [
                'login', 'logout', 'register', 'dashboard', 'trimly-root',
                'maintenance-check', 'up', 'branches', 'staff', 'customers',
                'services', 'appointments', 'payments', 'reports', 'audit',
                'settings', 'booking', 'portal', 'shop', 'api',
            ];

            if (! in_array($slug, $reserved, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build the appropriate HTTP 503 response.
     */
    protected function buildMaintenanceResponse(Request $request, string $type = 'workspace'): Response
    {
        if ($request->expectsJson()) {
            $message = $type === 'customer'
                ? 'Online booking and customer services are temporarily unavailable due to scheduled maintenance. Please try again later.'
                : 'Trimly is currently under maintenance. Please try again later.';

            return response()->json([
                'message' => $message,
            ], 503);
        }

        if ($type === 'customer') {
            return response()->view('maintenance', [
                'headline' => 'Service Under Maintenance',
                'submessage' => 'Online booking and customer services are temporarily unavailable due to scheduled maintenance. Please check back shortly.',
                'isCustomer' => true,
            ], 503);
        }

        return response()->view('maintenance', [
            'headline' => 'Under Maintenance',
            'submessage' => 'Tenant workspaces are temporarily unavailable.',
            'isCustomer' => false,
        ], 503);
    }
}