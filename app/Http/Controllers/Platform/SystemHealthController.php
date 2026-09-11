<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\SystemHealthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SystemHealthController extends Controller
{
    /**
     * Display the System Health dashboard.
     */
    public function index(Request $request, SystemHealthService $healthService): View
    {
        Gate::authorize('viewSystemHealth');

        $health = $healthService->checkAll();

        return view('platform.health.index', compact('health'));
    }

    /**
     * Re-run system health checks and redirect back with updated status.
     */
    public function refresh(Request $request, SystemHealthService $healthService): View|JsonResponse|RedirectResponse
    {
        Gate::authorize('viewSystemHealth');

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'System health checks re-run successfully.',
                'health' => $healthService->checkAll(),
            ]);
        }

        return redirect()
            ->route('platform.health.index')
            ->with('success', 'System health checks refreshed successfully. All diagnostics are up to date.');
    }

    public function live(Request $request, SystemHealthService $healthService): JsonResponse
    {
        Gate::authorize('viewSystemHealth');

        return response()->json([
            'health' => $healthService->checkAll(),
        ]);
    }
}
