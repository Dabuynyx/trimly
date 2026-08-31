<?php

namespace App\Http\Middleware;

use App\Models\TenantFeature;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class FeatureEnabled
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = Auth::user();

        if (! $user || ! $user->tenant_id) {
            abort(403);
        }

        $enabled = TenantFeature::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('feature', $feature)
            ->where('enabled', true)
            ->exists();

        if (! $enabled) {
            abort(403, 'This feature is not enabled for your workspace.');
        }

        return $next($request);
    }
}
