<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MaintenanceModeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected MaintenanceModeService $maintenanceService
    ) {}

    public function index(): View
    {
        $this->maintenanceService->checkAndProcessSchedule();

        $totalClients = Tenant::count();
        $activeClients = Tenant::where('status', 'active')->count();
        $inactiveClients = Tenant::where('status', 'inactive')->count();

        $totalBranches = \App\Models\Branch::count();
        $totalOwners = User::where('role', 'manager')->count();

        $recentClients = Tenant::query()
            ->latest()
            ->limit(5)
            ->get();

        $recentActivity = \App\Models\AuditLog::query()
            ->latest()
            ->limit(10)
            ->with('user')
            ->get();

        $overviewStatus = $this->maintenanceService->getOverviewStatus();
        $maintenanceMode = $overviewStatus['is_active'];

        return view('platform.dashboard', compact(
            'totalClients',
            'activeClients',
            'inactiveClients',
            'totalBranches',
            'totalOwners',
            'recentClients',
            'recentActivity',
            'maintenanceMode',
            'overviewStatus'
        ));
    }

    public function live(): \Illuminate\Http\JsonResponse
    {
        $this->maintenanceService->checkAndProcessSchedule();

        $totalClients = Tenant::count();
        $activeClients = Tenant::where('status', 'active')->count();
        $inactiveClients = Tenant::where('status', 'inactive')->count();
        $totalBranches = \App\Models\Branch::count();
        $totalOwners = User::where('role', 'manager')->count();
        $overviewStatus = $this->maintenanceService->getOverviewStatus();
        $workspacesAccessible = $overviewStatus['workspaces_accessible'];
        $maintenanceMode = $overviewStatus['is_active'];

        $displayActiveClients = $workspacesAccessible ? $activeClients : 0;
        $displayInactiveClients = $workspacesAccessible ? $inactiveClients : $totalClients;

        $recentActivity = \App\Models\AuditLog::query()
            ->latest()
            ->limit(10)
            ->with('user')
            ->get();

        return response()->json([
            'total_clients' => $totalClients,
            'active_clients' => $displayActiveClients,
            'inactive_clients' => $displayInactiveClients,
            'total_branches' => $totalBranches,
            'total_owners' => $totalOwners,
            'maintenance_mode' => $maintenanceMode,
            'overview_status' => $overviewStatus,
            'recent_activity' => $recentActivity->map(fn ($log) => [
                'id' => $log->id,
                'event_label' => ucfirst(str_replace('_', ' ', $log->event)),
                'actor' => $log->user?->name ?? 'System',
                'created_at_human' => $log->created_at->diffForHumans(),
            ]),
        ]);
    }
}
