<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->role === 'root') {
            return redirect()->route('platform.dashboard');
        }

        if (! $user || $user->tenant_id === null || ! $user->is_active) {
            abort(403, 'Your account is inactive or frozen.');
        }

        if ($user->role === 'customer') {
            abort(403, 'Customers cannot access administration workspaces.');
        }

        $tenant = \App\Models\Tenant::find($user->tenant_id);

        if (! $tenant || $tenant->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort(403, 'Your tenant workspace is not active.');
        }

        return $next($request);
    }
}
