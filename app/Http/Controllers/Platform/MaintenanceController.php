<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\MaintenanceModeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function __construct(
        protected MaintenanceModeService $maintenanceService
    ) {}

    public function index(): View
    {
        $this->maintenanceService->checkAndProcessSchedule();

        $isActive = $this->maintenanceService->isActive();
        $isScheduled = $this->maintenanceService->isScheduled();
        $scheduledDetails = $this->maintenanceService->getScheduledDetails();
        $activeDetails = $this->maintenanceService->getActiveDetails();
        $lastCompleted = $this->maintenanceService->getLastCompletedDetails();
        $history = $this->maintenanceService->getHistory(20);
        $reasons = MaintenanceModeService::REASONS;
        $scopes = $this->maintenanceService->getScopeStatuses();

        return view('platform.maintenance.index', compact(
            'isActive',
            'isScheduled',
            'scheduledDetails',
            'activeDetails',
            'lastCompleted',
            'history',
            'reasons',
            'scopes'
        ));
    }

    public function live(): JsonResponse
    {
        $this->maintenanceService->checkAndProcessSchedule();

        $isActive = $this->maintenanceService->isActive();
        $isScheduled = $this->maintenanceService->isScheduled();
        $activeDetails = $this->maintenanceService->getActiveDetails();
        $scheduledDetails = $this->maintenanceService->getScheduledDetails();
        $lastCompleted = $this->maintenanceService->getLastCompletedDetails();
        $history = $this->maintenanceService->getHistory(20);

        $now = Carbon::now();

        $elapsedSeconds = null;
        if ($isActive && $activeDetails['started_at']) {
            $elapsedSeconds = max(0, $now->getTimestamp() - $activeDetails['started_at']->getTimestamp());
        }

        $secondsUntilStart = null;
        if ($isScheduled && $scheduledDetails && $scheduledDetails['scheduled_start']) {
            $secondsUntilStart = max(0, $now->diffInSeconds($scheduledDetails['scheduled_start'], false));
        }

        $secondsUntilEnd = null;
        if ($isActive && $activeDetails['scheduled_end']) {
            $secondsUntilEnd = $now->diffInSeconds($activeDetails['scheduled_end'], false);
        }

        return response()->json([
            'server_time' => $now->toIso8601String(),
            'is_active' => $isActive,
            'is_scheduled' => $isScheduled,
            'state' => $isActive ? 'active' : ($isScheduled ? 'scheduled' : 'operational'),
            'state_badge' => $isActive ? 'Active' : ($isScheduled ? 'Scheduled' : 'Operational'),
            'elapsed_seconds' => $elapsedSeconds,
            'seconds_until_start' => $secondsUntilStart,
            'seconds_until_end' => $secondsUntilEnd,
            'active_details' => [
                'reason' => $activeDetails['reason'],
                'description' => $activeDetails['description'],
                'started_at' => $activeDetails['started_at']?->format('M j, Y H:i:s T'),
                'started_at_time' => $activeDetails['started_at']?->format('H:i T'),
                'started_at_iso' => $activeDetails['started_at']?->toIso8601String(),
                'started_by_name' => $activeDetails['started_by_name'],
                'source' => $activeDetails['source'],
                'source_label' => ucfirst(str_replace('_', ' ', $activeDetails['source'])),
                'elapsed_human' => $activeDetails['elapsed_human'],
                'scheduled_end' => $activeDetails['scheduled_end']?->format('M j, Y H:i T'),
                'scheduled_end_iso' => $activeDetails['scheduled_end']?->toIso8601String(),
                'scheduled_end_input' => $activeDetails['scheduled_end']?->format('Y-m-d\TH:i'),
                'auto_end' => $activeDetails['auto_end'],
                'window_status' => $activeDetails['window_status'],
            ],
            'scheduled_details' => $scheduledDetails ? [
                'scheduled_start' => $scheduledDetails['scheduled_start']->format('M j, Y H:i:s T'),
                'scheduled_start_short' => $scheduledDetails['scheduled_start']->format('M j, H:i T'),
                'scheduled_start_iso' => $scheduledDetails['scheduled_start']->toIso8601String(),
                'scheduled_end' => $scheduledDetails['scheduled_end']?->format('M j, Y H:i T'),
                'scheduled_end_iso' => $scheduledDetails['scheduled_end']?->toIso8601String(),
                'duration_planned' => $scheduledDetails['duration_planned'],
                'time_until_start' => $scheduledDetails['time_until_start'],
                'auto_end' => $scheduledDetails['auto_end'],
                'reason' => $scheduledDetails['reason'],
                'description' => $scheduledDetails['description'],
                'scheduled_by_name' => $scheduledDetails['scheduled_by_name'],
            ] : null,
            'last_completed' => $lastCompleted ? [
                'reason' => $lastCompleted['reason'],
                'description' => $lastCompleted['description'],
                'duration_human' => $lastCompleted['duration_human'],
                'started_by_name' => $lastCompleted['started_by_name'],
                'ended_at' => $lastCompleted['ended_at']?->format('M j, Y H:i:s T'),
                'ended_at_human' => $lastCompleted['ended_at']?->diffForHumans(),
            ] : null,
            'history' => $history->map(fn ($item) => [
                'id' => $item['id'],
                'event' => $item['event'],
                'is_completed' => $item['is_completed'],
                'timestamp_formatted' => $item['timestamp']->format('M j, Y H:i:s'),
                'timestamp_human' => $item['timestamp']->diffForHumans(),
                'reason' => $item['reason'],
                'description' => $item['description'],
                'duration_human' => $item['duration_human'],
                'scheduled_end' => $item['scheduled_end']?->format('M j, H:i'),
                'actor_name' => $item['actor_name'],
                'actor_email' => $item['actor_email'],
                'source' => $item['source'],
                'source_label' => ucfirst(str_replace('_', ' ', $item['source'])),
                'ip_address' => $item['ip_address'],
            ]),
            'scopes' => $this->maintenanceService->getScopeStatuses(),
        ]);
    }

    public function enable(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'schedule_mode' => ['nullable', 'in:immediate,scheduled'],
            'window_start' => ['nullable', 'date'],
            'window_end' => ['nullable', 'date', function ($attribute, $value, $fail) use ($request) {
                if ($value && $request->filled('window_start')) {
                    if (strtotime($value) < strtotime($request->input('window_start'))) {
                        $fail('The expected completion time must be at or after the start time.');
                    }
                }
            }],
            'auto_end' => ['nullable', 'boolean'],
        ]);

        $reason = ! empty($validated['reason']) ? $validated['reason'] : 'Routine Maintenance';
        $description = $validated['description'] ?? null;
        $windowStart = $validated['window_start'] ?? null;
        $windowEnd = $validated['window_end'] ?? null;
        $autoEnd = $request->boolean('auto_end', false);

        $scheduleMode = $validated['schedule_mode'] ?? null;
        $isFutureStart = false;

        if ($scheduleMode === 'scheduled') {
            if (! $windowStart) {
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => 'A scheduled start time is required to schedule maintenance.'], 422);
                }
                return back()->withErrors(['window_start' => 'A scheduled start time is required to schedule maintenance.'])->withInput();
            }

            $startCarbon = Carbon::parse($windowStart);
            if (! $startCarbon->isFuture()) {
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => 'The scheduled start time must be in the future.'], 422);
                }
                return back()->withErrors(['window_start' => 'The scheduled start time must be in the future.'])->withInput();
            }
            $isFutureStart = true;
        } elseif (! $scheduleMode && $windowStart) {
            $startCarbon = Carbon::parse($windowStart);
            $isFutureStart = $startCarbon->isFuture();
        }

        if ($isFutureStart) {
            $scheduled = $this->maintenanceService->schedule(
                reason: $reason,
                description: $description,
                scheduledStart: $windowStart,
                scheduledEnd: $windowEnd,
                autoEnd: $autoEnd,
                user: Auth::user(),
                source: 'maintenance_module'
            );

            if (! $scheduled) {
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => 'Maintenance is already active or scheduled.'], 422);
                }
                return back()->with('info', 'Maintenance is already active or scheduled.');
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Maintenance window scheduled successfully. Workspaces remain online until start time.',
                    'state' => 'scheduled',
                ]);
            }

            return redirect()->route('platform.maintenance.index')
                ->with('success', 'Maintenance window scheduled successfully. Workspaces remain online until the scheduled start time.');
        }

        $source = $request->input('source', 'maintenance_module');

        $enabled = $this->maintenanceService->enableImmediately(
            reason: $reason,
            description: $description,
            scheduledEnd: $windowEnd,
            autoEnd: $autoEnd,
            user: Auth::user(),
            source: $source
        );

        if (! $enabled) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Maintenance mode is already active.'], 422);
            }
            return back()->with('info', 'Maintenance mode is already active.');
        }

        if ($request->expectsJson()) {
            $activeDetails = $this->maintenanceService->getActiveDetails();
            return response()->json([
                'success' => true,
                'message' => 'Maintenance mode has been enabled immediately. Tenant workspace access is suspended.',
                'state' => 'active',
                'started_at_iso' => $activeDetails['started_at']?->toIso8601String(),
                'server_time' => Carbon::now()->toIso8601String(),
                'overview_status' => $this->maintenanceService->getOverviewStatus(),
            ]);
        }

        if ($request->input('redirect_to') === 'overview') {
            return redirect()->route('platform.dashboard')
                ->with('success', 'Maintenance mode has been enabled immediately. Tenant workspace access is suspended.');
        }

        if ($request->input('redirect_to') === 'settings') {
            return redirect()->route('platform.settings.index')
                ->with('success', 'Maintenance mode has been enabled immediately. Tenant workspace access is suspended.');
        }

        return redirect()->route('platform.maintenance.index')
            ->with('success', 'Maintenance mode has been enabled immediately. Tenant workspace access is suspended.');
    }

    public function disable(Request $request): JsonResponse|RedirectResponse
    {
        $source = $request->input('source', 'maintenance_module');

        $disabled = $this->maintenanceService->disable(
            user: Auth::user(),
            source: $source
        );

        if (! $disabled) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Maintenance mode is already inactive.'], 422);
            }
            return back()->with('info', 'Maintenance mode is already inactive.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Maintenance mode has been disabled. Normal workspace operations are restored.',
                'state' => 'operational',
                'overview_status' => $this->maintenanceService->getOverviewStatus(),
            ]);
        }

        if ($request->input('redirect_to') === 'overview') {
            return redirect()->route('platform.dashboard')
                ->with('success', 'Maintenance mode has been disabled. Normal workspace operations are restored.');
        }

        if ($request->input('redirect_to') === 'settings') {
            return redirect()->route('platform.settings.index')
                ->with('success', 'Maintenance mode has been disabled. Normal workspace operations are restored.');
        }

        return redirect()->route('platform.maintenance.index')
            ->with('success', 'Maintenance mode has been disabled. Normal workspace operations are restored.');
    }

    public function cancel(Request $request): JsonResponse|RedirectResponse
    {
        $cancelled = $this->maintenanceService->cancelSchedule(
            user: Auth::user(),
            source: 'maintenance_module'
        );

        if (! $cancelled) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'No pending scheduled maintenance to cancel.'], 422);
            }
            return back()->with('info', 'No pending scheduled maintenance to cancel.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Scheduled maintenance has been successfully cancelled.',
                'state' => 'operational',
            ]);
        }

        return redirect()->route('platform.maintenance.index')
            ->with('success', 'Scheduled maintenance has been successfully cancelled.');
    }

    public function extend(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'new_window_end' => ['required', 'date'],
            'auto_end' => ['nullable', 'boolean'],
        ]);

        $extended = $this->maintenanceService->extend(
            newScheduledEnd: $validated['new_window_end'],
            autoEnd: $request->boolean('auto_end', false),
            user: Auth::user(),
            source: 'maintenance_module'
        );

        if (! $extended) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Cannot extend maintenance window because maintenance is not active.'], 422);
            }
            return back()->with('info', 'Cannot extend maintenance window because maintenance is not currently active.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Maintenance target window has been updated.',
            ]);
        }

        return redirect()->route('platform.maintenance.index')
            ->with('success', 'Maintenance target window has been updated.');
    }

    public function toggleScope(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'scope' => ['required', 'string', 'in:workspaces,public_booking'],
            'enabled' => ['required', 'boolean'],
        ]);

        $scope = $validated['scope'];
        $enabled = $request->boolean('enabled');

        $updated = $this->maintenanceService->setScopeStatus(
            scope: $scope,
            enabled: $enabled,
            user: Auth::user()
        );

        if (! $updated) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update maintenance scope.',
                ], 422);
            }

            return back()->with('error', 'Failed to update maintenance scope.');
        }

        $scopeStatuses = $this->maintenanceService->getScopeStatuses();
        $targetScope = $scopeStatuses[$scope];
        $message = "{$targetScope['name']} maintenance scope set to {$targetScope['status_label']}.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'scope' => $scope,
                'enabled' => $enabled,
                'scope_data' => $targetScope,
                'scopes' => $scopeStatuses,
                'overview_status' => $this->maintenanceService->getOverviewStatus(),
            ]);
        }

        return redirect()->route('platform.maintenance.index')->with('success', $message);
    }
}
