<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        $maintenanceService = app(\App\Services\MaintenanceModeService::class);
        $maintenanceService->checkAndProcessSchedule();

        // 1. Unconditional PROTECTED bypasses: ROOT console & Auth endpoints
        if ($request->is('/') || $request->is('login') || $request->is('login/*') || $request->is('logout') || $request->is('maintenance-check')) {
            return $next($request);
        }

        $user = $request->user();

        if ($user && $user->role === 'root' && $user->tenant_id === null) {
            return $next($request);
        }

        if ($request->is('trimly-root') || $request->is('trimly-root/*')) {
            return $next($request);
        }

        // 2. CONTROLLABLE: Public Booking & Customer Portal
        if ($request->is('booking') || $request->is('booking/*') || $request->is('portal') || $request->is('portal/*')) {
            if (! $maintenanceService->isPublicBookingAccessible()) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Online booking is temporarily unavailable due to scheduled maintenance. Please try again later.',
                    ], 503);
                }

                return response()->view('maintenance', [
                    'headline' => 'Booking Under Maintenance',
                    'submessage' => 'Online booking is temporarily unavailable due to scheduled maintenance. Please check back shortly.',
                ], 503);
            }

            return $next($request);
        }

        // 3. CONTROLLABLE: Tenant Workspaces & Platform Resources
        if (! $maintenanceService->isWorkspacesAccessible()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Trimly is currently under maintenance. Please try again later.',
                ], 503);
            }

            return response()->view('maintenance', [], 503);
        }

        return $next($request);
    }
}