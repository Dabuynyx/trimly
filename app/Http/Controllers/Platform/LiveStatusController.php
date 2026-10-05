<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\PlatformNotification;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MaintenanceModeService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LiveStatusController extends Controller
{
    public function __construct(
        protected MaintenanceModeService $maintenanceService
    ) {}

    public function index(): JsonResponse
    {
        $this->maintenanceService->checkAndProcessSchedule();

        $isActive = $this->maintenanceService->isActive();
        $isScheduled = $this->maintenanceService->isScheduled();
        $scheduledDetails = $this->maintenanceService->getScheduledDetails();

        $now = Carbon::now();

        $overviewStatus = $this->maintenanceService->getOverviewStatus();
        $workspacesAccessible = $overviewStatus['workspaces_accessible'];
        $totalClients = Tenant::query()->count();
        $activeClients = $workspacesAccessible ? Tenant::query()->where('status', 'active')->count() : 0;
        $inactiveClients = $workspacesAccessible ? Tenant::query()->where('status', 'inactive')->count() : $totalClients;

        return response()->json([
            'server_time' => $now->toIso8601String(),
            'maintenance_mode' => $isActive,
            'is_scheduled' => $isScheduled,
            'scheduled_start' => $scheduledDetails['scheduled_start'] ?? null,
            'scheduled_start_human' => isset($scheduledDetails['scheduled_start']) ? $scheduledDetails['scheduled_start']?->format('M j, Y H:i T') : null,
            'time_until_start' => $scheduledDetails['time_until_start'] ?? null,
            'overview_status' => $overviewStatus,
            'latest_audit_id' => AuditLog::query()->max('id') ?? 0,
            'unread_notifications_count' => NotificationService::getUnreadCountForRoot(),
            'latest_notification_id' => PlatformNotification::query()->max('id') ?? 0,
            'kpis' => [
                'total_clients' => $totalClients,
                'active_clients' => $activeClients,
                'inactive_clients' => $inactiveClients,
                'total_branches' => Branch::query()->count(),
                'total_owners' => User::query()->where('role', 'manager')->count(),
            ],
        ]);
    }

    public function check(): JsonResponse
    {
        $this->maintenanceService->checkAndProcessSchedule();

        return response()->json([
            'maintenance_mode' => $this->maintenanceService->isActive(),
        ]);
    }
}
