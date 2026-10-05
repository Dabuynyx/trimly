<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class TrimlyRedirectIfAuthenticated
{
    protected static $redirectToCallback;

    public static function using(callable $callback): void
    {
        static::$redirectToCallback = $callback;
    }

    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                $user = Auth::guard($guard)->user();

                $maintenanceService = app(\App\Services\MaintenanceModeService::class);
                if ($maintenanceService->isActive() && (! $user || $user->role !== 'root')) {
                    continue;
                }

                return redirect($this->redirectTo($request));
            }
        }

        return $next($request);
    }

    protected function redirectTo(Request $request): ?string
    {
        if (static::$redirectToCallback) {
            return call_user_func(static::$redirectToCallback, $request);
        }

        $user = Auth::user();

        if ($user && $user->role === 'root') {
            return route('platform.dashboard');
        }

        if ($user && in_array($user->role, ['manager', 'staff'], true)) {
            return route('workspace.dashboard');
        }

        if ($user && $user->role === 'customer') {
            if ($user->tenant && $user->tenant->status === 'active' && $user->tenant->is_active) {
                return route('customer.dashboard', $user->tenant->slug);
            }
            if ($user->tenant) {
                return route('customer.login', $user->tenant->slug);
            }
        }

        if (Route::has('workspace.dashboard')) {
            return route('workspace.dashboard');
        }

        if (Route::has('dashboard')) {
            return route('dashboard');
        }

        return '/workspace/login';
    }
}
