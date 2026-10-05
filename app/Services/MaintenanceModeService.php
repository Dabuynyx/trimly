<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\NotificationService;
use App\Traits\Auditable;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class MaintenanceModeService
{
    use Auditable;

    public const REASONS = [
        'Deployment' => 'Deployment',
        'Database migration' => 'Database migration',
        'Major update' => 'Major update',
        'Emergency fix' => 'Emergency fix',
        'Security incident' => 'Security incident',
        'Infrastructure work' => 'Infrastructure work',
        'Other' => 'Other',
    ];

    /**
     * Format a duration in seconds into a precise, human-readable string.
     */
    public static function formatDuration(int $totalSec): string
    {
        if ($totalSec <= 0) {
            return '0 seconds';
        }

        $d = intdiv($totalSec, 86400);
        $h = intdiv($totalSec % 86400, 3600);
        $m = intdiv($totalSec % 3600, 60);
        $s = $totalSec % 60;

        if ($d > 0) {
            $res = $d . ' ' . ($d === 1 ? 'day' : 'days');
            if ($h > 0) {
                $res .= ', ' . $h . ' ' . ($h === 1 ? 'hour' : 'hours');
            }
            return $res;
        }

        if ($h > 0) {
            return sprintf('%dh %02dm %02ds', $h, $m, $s);
        }

        if ($m > 0) {
            return sprintf('%dm %02ds', $m, $s);
        }

        return $s . ' ' . ($s === 1 ? 'second' : 'seconds');
    }

    public function isActive(): bool
    {
        $active = filter_var(root_setting('general_maintenance_mode', false), FILTER_VALIDATE_BOOLEAN);

        if (! $active) {
            return false;
        }

        // Auto-end check: if active maintenance period has an auto_end time in the past, treat as OFF and auto-disable
        $autoEnd = filter_var(root_setting('maintenance_auto_end', false), FILTER_VALIDATE_BOOLEAN);
        $scheduledEndStr = root_setting('maintenance_scheduled_end');

        if ($autoEnd && $scheduledEndStr) {
            $scheduledEnd = Carbon::parse($scheduledEndStr);
            if ($scheduledEnd->lessThanOrEqualTo(Carbon::now())) {
                $this->disable(null, source: 'scheduled_task');
                return false;
            }
        }

        return true;
    }

    public function isWorkspacesAccessible(): bool
    {
        $override = root_setting('maintenance_scope_workspaces');
        if ($override !== null && $override !== '') {
            return filter_var($override, FILTER_VALIDATE_BOOLEAN);
        }

        return ! $this->isActive();
    }

    public function isPublicBookingAccessible(): bool
    {
        $override = root_setting('maintenance_scope_public_booking');
        if ($override !== null && $override !== '') {
            return filter_var($override, FILTER_VALIDATE_BOOLEAN);
        }

        return ! $this->isActive();
    }

    public function isCustomerInterfaceAccessible(): bool
    {
        return $this->isPublicBookingAccessible();
    }

    public function getScopeStatuses(): array
    {
        $workspacesAccessible = $this->isWorkspacesAccessible();
        $bookingAccessible = $this->isPublicBookingAccessible();

        return [
            'workspaces' => [
                'scope' => 'workspaces',
                'name' => 'Tenant Workspaces',
                'category' => 'controllable',
                'accessible' => $workspacesAccessible,
                'status_label' => $workspacesAccessible ? 'Online' : 'Blocked (503)',
                'badge_class' => $workspacesAccessible ? 'active' : 'suspended',
                'description' => 'Dashboards, branches, staff, customers, appointments',
                'impact_note' => $workspacesAccessible ? 'Workspaces operational. Client dashboard traffic permitted.' : 'Workspace dashboards and routes return HTTP 503.',
            ],
            'public_booking' => [
                'scope' => 'public_booking',
                'name' => 'Public Booking',
                'category' => 'controllable',
                'accessible' => $bookingAccessible,
                'status_label' => $bookingAccessible ? 'Online' : 'Blocked (503)',
                'badge_class' => $bookingAccessible ? 'active' : 'suspended',
                'description' => 'Customer self-service booking links at /booking/{tenant}',
                'impact_note' => $bookingAccessible ? 'Booking portal accessible to clients.' : 'Customer booking traffic blocked with HTTP 503.',
            ],
            'root_console' => [
                'scope' => 'root_console',
                'name' => 'ROOT Console',
                'category' => 'protected',
                'accessible' => true,
                'status_label' => 'Always Online',
                'badge_class' => 'active',
                'description' => 'Platform administration, clients, vault, audit at /trimly-root/*',
                'impact_note' => 'Platform administration is permanently guarded and cannot be locked out.',
            ],
            'authentication' => [
                'scope' => 'authentication',
                'name' => 'Authentication Endpoints',
                'category' => 'protected',
                'accessible' => true,
                'status_label' => 'Accessible',
                'badge_class' => 'active',
                'description' => '/workspace/login and /workspace/logout for platform and workspace users',
                'impact_note' => 'Authentication remains online for session recovery and platform login.',
            ],
            'tenant_data' => [
                'scope' => 'tenant_data',
                'name' => 'Tenant & User Data Invariants',
                'category' => 'invariant',
                'accessible' => true,
                'status_label' => 'Never Mutated',
                'badge_class' => 'active',
                'description' => 'Tenant active flags, user records, and billing status',
                'impact_note' => 'Tenant and user database records remain unmodified and protected.',
            ],
        ];
    }

    /**
     * Get the canonical maintenance status and operational impact summary for the Platform Overview.
     */
    public function getOverviewStatus(): array
    {
        $isActive = $this->isActive();
        $workspacesAccessible = $this->isWorkspacesAccessible();
        $bookingAccessible = $this->isPublicBookingAccessible();

        $affected = [];
        $operational = [];

        if (! $workspacesAccessible) {
            $affected[] = 'Tenant Workspaces';
        } else {
            $operational[] = 'Tenant Workspaces';
        }

        if (! $bookingAccessible) {
            $affected[] = 'Public Booking';
        } else {
            $operational[] = 'Public Booking';
        }

        $operational[] = 'ROOT Console';
        $operational[] = 'Authentication Endpoints';

        $statusLabel = $isActive ? 'Maintenance On' : 'Operational';

        if (! $isActive) {
            if (! $workspacesAccessible && ! $bookingAccessible) {
                $description = 'Tenant workspaces and public booking blocked';
            } elseif (! $workspacesAccessible) {
                $description = 'Tenant workspaces blocked · Public booking operational';
            } elseif (! $bookingAccessible) {
                $description = 'Public booking disabled · Tenant workspaces operational';
            } else {
                $description = 'All client workspaces are running normally';
            }
        } else {
            if (! $workspacesAccessible && ! $bookingAccessible) {
                $description = 'Tenant workspaces and public booking blocked';
            } elseif (! $workspacesAccessible) {
                $description = 'Tenant workspaces blocked · Public booking operational';
            } elseif (! $bookingAccessible) {
                $description = 'Public booking disabled · Tenant workspaces operational';
            } else {
                $description = 'Workspaces and public booking operational';
            }
        }

        $totalClientsFoot = $workspacesAccessible ? 'All time' : 'Workspace access suspended';
        $activeClientsFoot = $workspacesAccessible ? 'Operating normally' : 'None active';
        $inactiveClientsFoot = $workspacesAccessible ? 'Not active' : 'Workspace access suspended';

        return [
            'is_active' => $isActive,
            'status_label' => $statusLabel,
            'description' => $description,
            'workspaces_accessible' => $workspacesAccessible,
            'public_booking_accessible' => $bookingAccessible,
            'affected_areas' => $affected,
            'operational_areas' => $operational,
            'total_clients_foot' => $totalClientsFoot,
            'active_clients_foot' => $activeClientsFoot,
            'inactive_clients_foot' => $inactiveClientsFoot,
        ];
    }

    public function setScopeStatus(string $scope, bool $enabled, ?User $user = null): bool
    {
        if (! in_array($scope, ['workspaces', 'public_booking'], true)) {
            return false;
        }

        $settingKey = 'maintenance_scope_' . $scope;
        $previousState = $scope === 'workspaces' ? $this->isWorkspacesAccessible() : $this->isPublicBookingAccessible();

        set_root_setting($settingKey, $enabled ? '1' : '0');

        $actorName = $user?->name ?? 'Root Administrator';
        $scopeName = $scope === 'workspaces' ? 'Tenant Workspaces' : 'Public Booking';
        $action = $enabled ? 'restored to Online' : 'set to Maintenance (Blocked 503)';

        $this->logAudit('maintenance_scope_toggled', null, [
            'scope' => $scope,
            'scope_name' => $scopeName,
            'previous_state' => $previousState,
            'new_state' => $enabled,
            'toggled_by_name' => $actorName,
            'reason' => "{$scopeName} {$action}",
            'description' => "Changed {$scopeName} operational state to " . ($enabled ? 'Online' : 'Blocked (503)'),
        ], 'platform_administration', 'warning');

        NotificationService::notifyRoot(
            title: "Operational Scope Updated: {$scopeName}",
            message: "{$scopeName} maintenance scope was {$action} by {$actorName}.",
            type: 'maintenance',
            actionUrl: route('platform.maintenance.index'),
            metadata: [
                'scope' => $scope,
                'enabled' => $enabled,
            ]
        );

        return true;
    }

    public function isScheduled(): bool
    {
        if ($this->isActive()) {
            return false;
        }

        $scheduledStart = root_setting('maintenance_scheduled_start');
        if (! $scheduledStart) {
            return false;
        }

        return Carbon::parse($scheduledStart)->isFuture();
    }

    public function getScheduledDetails(): ?array
    {
        $scheduledStartStr = root_setting('maintenance_scheduled_start');
        if (! $scheduledStartStr) {
            return null;
        }

        $start = Carbon::parse($scheduledStartStr);
        $endStr = root_setting('maintenance_scheduled_end');
        $end = $endStr ? Carbon::parse($endStr) : null;
        $now = Carbon::now();

        $autoEnd = (root_setting('maintenance_auto_end', '0') === '1');
        $secondsUntilStart = max(0, $now->diffInSeconds($start, false));
        $timeUntilStart = $start->isFuture() ? self::formatDuration($secondsUntilStart) : 'Due now';
        $durationPlanned = $end ? self::formatDuration(max(0, $start->diffInSeconds($end, false))) : 'Open-ended';

        return [
            'scheduled_start' => $start,
            'scheduled_end' => $end,
            'auto_end' => $autoEnd,
            'reason' => root_setting('maintenance_reason', 'Scheduled Maintenance'),
            'description' => root_setting('maintenance_description'),
            'scheduled_by_id' => root_setting('maintenance_scheduled_by_id'),
            'scheduled_by_name' => root_setting('maintenance_scheduled_by_name', 'Root Administrator'),
            'time_until_start' => $timeUntilStart,
            'duration_planned' => $durationPlanned,
            'is_due' => $start->lessThanOrEqualTo($now),
        ];
    }

    public function getActiveDetails(): array
    {
        $isActive = $this->isActive();
        $startedAtStr = root_setting('maintenance_started_at');
        $startedAt = $startedAtStr ? Carbon::parse($startedAtStr) : null;

        $endStr = root_setting('maintenance_scheduled_end');
        $scheduledEnd = $endStr ? Carbon::parse($endStr) : null;
        $autoEnd = (root_setting('maintenance_auto_end', '0') === '1');

        $now = Carbon::now();
        $elapsedSeconds = $startedAt ? max(0, $now->getTimestamp() - $startedAt->getTimestamp()) : 0;
        $elapsedHuman = $startedAt ? self::formatDuration($elapsedSeconds) : 'Just started';

        $windowStatus = $this->evaluateActiveWindowStatus($scheduledEnd, $autoEnd, $isActive);

        return [
            'is_active' => $isActive,
            'reason' => root_setting('maintenance_reason', 'Routine Maintenance'),
            'description' => root_setting('maintenance_description'),
            'started_at' => $startedAt,
            'started_by_id' => root_setting('maintenance_started_by_id'),
            'started_by_name' => root_setting('maintenance_started_by_name', 'Root Administrator'),
            'source' => root_setting('maintenance_source', 'maintenance_module'),
            'elapsed_seconds' => $elapsedSeconds,
            'elapsed_human' => $elapsedHuman,
            'scheduled_end' => $scheduledEnd,
            'auto_end' => $autoEnd,
            'window_status' => $windowStatus,
        ];
    }

    public function getLastCompletedDetails(): ?array
    {
        $endedAtStr = root_setting('maintenance_last_ended_at');
        if (! $endedAtStr) {
            $lastDisabled = AuditLog::query()
                ->where('event', 'maintenance_disabled')
                ->latest()
                ->first();

            if (! $lastDisabled) {
                return null;
            }

            $meta = $lastDisabled->metadata ?? [];
            return [
                'ended_at' => $lastDisabled->created_at,
                'started_at' => ! empty($meta['started_at']) ? Carbon::parse($meta['started_at']) : null,
                'duration_human' => $meta['duration_human'] ?? 'Unknown',
                'reason' => $meta['reason'] ?? 'Routine Maintenance',
                'description' => $meta['description'] ?? null,
                'started_by_name' => $meta['started_by_name'] ?? ($lastDisabled->user?->name ?? 'Root Administrator'),
                'ended_by_name' => $meta['ended_by_name'] ?? ($lastDisabled->user?->name ?? 'Root Administrator'),
            ];
        }

        return [
            'ended_at' => Carbon::parse($endedAtStr),
            'started_at' => root_setting('maintenance_last_started_at') ? Carbon::parse(root_setting('maintenance_last_started_at')) : null,
            'duration_human' => root_setting('maintenance_last_duration', 'Unknown'),
            'reason' => root_setting('maintenance_last_reason', 'Routine Maintenance'),
            'description' => root_setting('maintenance_last_description'),
            'started_by_name' => root_setting('maintenance_last_started_by_name', 'Root Administrator'),
            'ended_by_name' => root_setting('maintenance_last_ended_by_name', 'Root Administrator'),
        ];
    }

    public function enable(
        string $reason = 'Routine Maintenance',
        ?string $description = null,
        ?string $scheduledEnd = null,
        bool $autoEnd = false,
        ?User $user = null,
        string $source = 'maintenance_module'
    ): bool {
        return $this->enableImmediately($reason, $description, $scheduledEnd, $autoEnd, $user, $source);
    }

    public function enableImmediately(
        string $reason = 'Routine Maintenance',
        ?string $description = null,
        ?string $scheduledEnd = null,
        bool $autoEnd = false,
        ?User $user = null,
        string $source = 'maintenance_module'
    ): bool {
        if ($this->isActive()) {
            return false;
        }

        $now = Carbon::now();
        $endCarbon = $scheduledEnd ? Carbon::parse($scheduledEnd) : null;

        $actorId = $user?->id;
        $actorName = $user?->name ?? 'Root Administrator';

        set_root_setting('general_maintenance_mode', true);
        set_root_setting('maintenance_scope_workspaces', null);
        set_root_setting('maintenance_scope_public_booking', null);
        set_root_setting('maintenance_reason', $reason);
        set_root_setting('maintenance_description', $description);
        set_root_setting('maintenance_started_at', $now->toIso8601String());
        set_root_setting('maintenance_scheduled_start', null);
        set_root_setting('maintenance_scheduled_end', $endCarbon?->toIso8601String());
        set_root_setting('maintenance_auto_end', $autoEnd ? '1' : '0');
        set_root_setting('maintenance_started_by_id', $actorId);
        set_root_setting('maintenance_started_by_name', $actorName);
        set_root_setting('maintenance_source', $source);

        $this->logAudit('maintenance_enabled', null, [
            'previous_state' => false,
            'new_state' => true,
            'source' => $source,
            'reason' => $reason,
            'description' => $description,
            'started_at' => $now->toIso8601String(),
            'scheduled_end' => $endCarbon?->toIso8601String(),
            'auto_end' => $autoEnd,
            'started_by_name' => $actorName,
        ], 'platform_administration', 'warning');

        NotificationService::notifyRoot(
            title: 'Maintenance Mode Activated',
            message: "Platform maintenance was enabled immediately by {$actorName}. Client workspaces are blocked with HTTP 503.",
            type: 'maintenance',
            actionUrl: route('platform.maintenance.index'),
            metadata: ['reason' => $reason, 'started_at' => $now->toIso8601String()]
        );

        return true;
    }

    public function schedule(
        string $reason,
        ?string $description,
        string $scheduledStart,
        ?string $scheduledEnd = null,
        bool $autoEnd = false,
        ?User $user = null,
        string $source = 'maintenance_module'
    ): bool {
        if ($this->isActive()) {
            return false;
        }

        $startCarbon = Carbon::parse($scheduledStart);
        $endCarbon = $scheduledEnd ? Carbon::parse($scheduledEnd) : null;

        $actorId = $user?->id;
        $actorName = $user?->name ?? 'Root Administrator';

        // Set scheduled metadata without turning on general_maintenance_mode
        set_root_setting('maintenance_reason', $reason);
        set_root_setting('maintenance_description', $description);
        set_root_setting('maintenance_scheduled_start', $startCarbon->toIso8601String());
        set_root_setting('maintenance_scheduled_end', $endCarbon?->toIso8601String());
        set_root_setting('maintenance_auto_end', $autoEnd ? '1' : '0');
        set_root_setting('maintenance_scheduled_by_id', $actorId);
        set_root_setting('maintenance_scheduled_by_name', $actorName);
        set_root_setting('maintenance_source', $source);

        $this->logAudit('maintenance_scheduled', null, [
            'reason' => $reason,
            'description' => $description,
            'scheduled_start' => $startCarbon->toIso8601String(),
            'scheduled_end' => $endCarbon?->toIso8601String(),
            'auto_end' => $autoEnd,
            'scheduled_by_name' => $actorName,
            'source' => $source,
        ], 'platform_administration', 'warning');

        $startFormatted = $startCarbon->format('M j, Y H:i T');
        NotificationService::notifyRoot(
            title: 'Maintenance Window Scheduled',
            message: "Maintenance has been scheduled to start on {$startFormatted} by {$actorName}.",
            type: 'maintenance',
            actionUrl: route('platform.maintenance.index'),
            metadata: ['reason' => $reason, 'scheduled_start' => $startCarbon->toIso8601String()]
        );

        return true;
    }

    public function cancelSchedule(?User $user = null, string $source = 'maintenance_module'): bool
    {
        $scheduledStart = root_setting('maintenance_scheduled_start');
        if (! $scheduledStart && ! $this->isScheduled()) {
            return false;
        }

        $reason = root_setting('maintenance_reason', 'Scheduled Maintenance');
        $actorName = $user?->name ?? 'Root Administrator';

        set_root_setting('maintenance_scheduled_start', null);
        set_root_setting('maintenance_scheduled_end', null);
        set_root_setting('maintenance_auto_end', '0');
        set_root_setting('maintenance_scheduled_by_id', null);
        set_root_setting('maintenance_scheduled_by_name', null);
        set_root_setting('maintenance_reason', null);
        set_root_setting('maintenance_description', null);

        $this->logAudit('maintenance_cancelled', null, [
            'reason' => $reason,
            'cancelled_by_name' => $actorName,
            'source' => $source,
        ], 'platform_administration', 'warning');

        NotificationService::notifyRoot(
            title: 'Scheduled Maintenance Cancelled',
            message: "The scheduled maintenance window was cancelled by {$actorName}.",
            type: 'maintenance',
            actionUrl: route('platform.maintenance.index')
        );

        return true;
    }

    public function extend(
        string $newScheduledEnd,
        bool $autoEnd = false,
        ?User $user = null,
        string $source = 'maintenance_module'
    ): bool {
        if (! $this->isActive()) {
            return false;
        }

        $previousEnd = root_setting('maintenance_scheduled_end');
        $newEndCarbon = Carbon::parse($newScheduledEnd);
        $actorName = $user?->name ?? 'Root Administrator';

        set_root_setting('maintenance_scheduled_end', $newEndCarbon->toIso8601String());
        set_root_setting('maintenance_auto_end', $autoEnd ? '1' : '0');

        $this->logAudit('maintenance_schedule_extended', null, [
            'previous_end' => $previousEnd,
            'new_end' => $newEndCarbon->toIso8601String(),
            'auto_end' => $autoEnd,
            'extended_by_name' => $actorName,
            'source' => $source,
        ], 'platform_administration', 'warning');

        $endFormatted = $newEndCarbon->format('M j, Y H:i T');
        NotificationService::notifyRoot(
            title: 'Maintenance Window Extended',
            message: "Maintenance target completion was updated to {$endFormatted}.",
            type: 'maintenance',
            actionUrl: route('platform.maintenance.index'),
            metadata: ['new_end' => $newEndCarbon->toIso8601String()]
        );

        return true;
    }

    public function disable(?User $user = null, string $source = 'maintenance_module'): bool
    {
        $wasActive = filter_var(root_setting('general_maintenance_mode', false), FILTER_VALIDATE_BOOLEAN);
        $hasStaleState = root_setting('maintenance_scheduled_start') !== null
            || root_setting('maintenance_scheduled_end') !== null
            || root_setting('maintenance_scope_workspaces') !== null
            || root_setting('maintenance_scope_public_booking') !== null
            || root_setting('maintenance_started_at') !== null;

        if (! $wasActive && ! $hasStaleState) {
            return false;
        }

        $now = Carbon::now();
        $startedAtStr = root_setting('maintenance_started_at');
        $startedAt = $startedAtStr ? Carbon::parse($startedAtStr) : $now;

        $durationSeconds = max(0, $now->getTimestamp() - $startedAt->getTimestamp());
        $durationHuman = self::formatDuration($durationSeconds);

        $reason = root_setting('maintenance_reason', 'Routine Maintenance') ?: 'Routine Maintenance';
        $description = root_setting('maintenance_description');
        $scheduledEnd = root_setting('maintenance_scheduled_end');
        $startedById = root_setting('maintenance_started_by_id');
        $startedByName = root_setting('maintenance_started_by_name', 'Root Administrator');

        $endedById = $user?->id;
        $endedByName = $user?->name ?? ($source === 'scheduled_task' ? 'System Scheduler' : 'Root Administrator');

        set_root_setting('general_maintenance_mode', false);

        if ($wasActive) {
            // Record completed period
            set_root_setting('maintenance_last_started_at', $startedAt->toIso8601String());
            set_root_setting('maintenance_last_ended_at', $now->toIso8601String());
            set_root_setting('maintenance_last_duration', $durationHuman);
            set_root_setting('maintenance_last_reason', $reason);
            set_root_setting('maintenance_last_description', $description);
            set_root_setting('maintenance_last_started_by_name', $startedByName);
            set_root_setting('maintenance_last_ended_by_name', $endedByName);
        }

        // Clear active and scheduled metadata and scope overrides
        set_root_setting('maintenance_started_at', null);
        set_root_setting('maintenance_scheduled_start', null);
        set_root_setting('maintenance_scheduled_end', null);
        set_root_setting('maintenance_auto_end', '0');
        set_root_setting('maintenance_reason', null);
        set_root_setting('maintenance_description', null);
        set_root_setting('maintenance_started_by_id', null);
        set_root_setting('maintenance_started_by_name', null);
        set_root_setting('maintenance_source', null);
        set_root_setting('maintenance_scope_workspaces', null);
        set_root_setting('maintenance_scope_public_booking', null);

        if ($wasActive) {
            $this->logAudit('maintenance_disabled', null, [
                'previous_state' => true,
                'new_state' => false,
                'source' => $source,
                'reason' => $reason,
                'description' => $description,
                'started_at' => $startedAt->toIso8601String(),
                'ended_at' => $now->toIso8601String(),
                'duration_seconds' => $durationSeconds,
                'duration_human' => $durationHuman,
                'scheduled_end' => $scheduledEnd,
                'started_by_id' => $startedById,
                'started_by_name' => $startedByName,
                'ended_by_id' => $endedById,
                'ended_by_name' => $endedByName,
            ], 'platform_administration', 'warning');

            NotificationService::notifyRoot(
                title: 'Maintenance Mode Disabled',
                message: "Platform maintenance was disabled by {$endedByName}. Normal workspace operations are restored.",
                type: 'maintenance',
                actionUrl: route('platform.maintenance.index'),
                metadata: ['duration' => $durationHuman]
            );
        }

        return true;
    }

    public function checkAndProcessSchedule(?Carbon $now = null): array
    {
        $now = $now ?: Carbon::now();

        // Check 1: If NOT currently active, is there a scheduled maintenance due to start?
        if (! $this->isActive()) {
            $scheduledStartStr = root_setting('maintenance_scheduled_start');
            if ($scheduledStartStr) {
                $scheduledStart = Carbon::parse($scheduledStartStr);
                $scheduledEndStr = root_setting('maintenance_scheduled_end');
                $scheduledEnd = $scheduledEndStr ? Carbon::parse($scheduledEndStr) : null;

                // If scheduled window has already expired in the past, do not activate: cancel and clear it
                if ($scheduledEnd && $scheduledEnd->lessThanOrEqualTo($now)) {
                    $this->cancelSchedule(null, source: 'expired_schedule');
                    return [
                        'action' => 'expired_cancelled',
                        'scheduled_start' => $scheduledStart->toIso8601String(),
                        'scheduled_end' => $scheduledEnd->toIso8601String(),
                    ];
                }

                if ($scheduledStart->lessThanOrEqualTo($now)) {
                    // Activate scheduled maintenance!
                    $reason = root_setting('maintenance_reason', 'Scheduled Maintenance') ?: 'Scheduled Maintenance';
                    $description = root_setting('maintenance_description');
                    $autoEnd = (root_setting('maintenance_auto_end', '0') === '1');
                    $scheduledByName = root_setting('maintenance_scheduled_by_name', 'Root Administrator');
                    $scheduledById = root_setting('maintenance_scheduled_by_id');

                    set_root_setting('general_maintenance_mode', true);
                    set_root_setting('maintenance_started_at', $scheduledStart->toIso8601String());
                    set_root_setting('maintenance_scheduled_start', null);
                    set_root_setting('maintenance_started_by_id', $scheduledById);
                    set_root_setting('maintenance_started_by_name', $scheduledByName);
                    set_root_setting('maintenance_source', 'scheduled_task');

                    $this->logAudit('maintenance_activated', null, [
                        'previous_state' => false,
                        'new_state' => true,
                        'source' => 'scheduled_task',
                        'reason' => $reason,
                        'description' => $description,
                        'scheduled_start' => $scheduledStartStr,
                        'scheduled_end' => $scheduledEnd?->toIso8601String(),
                        'auto_end' => $autoEnd,
                        'started_by_name' => $scheduledByName,
                    ], 'platform_administration', 'warning');

                    NotificationService::notifyRoot(
                        title: 'Scheduled Maintenance Activated',
                        message: 'Scheduled maintenance is now active. Client workspace access is suspended.',
                        type: 'maintenance',
                        actionUrl: route('platform.maintenance.index'),
                        metadata: ['reason' => $reason]
                    );

                    return [
                        'action' => 'activated',
                        'reason' => $reason,
                        'started_at' => $scheduledStart->toIso8601String(),
                    ];
                }
            }

            return ['action' => 'none'];
        }

        // Check 2: If IS currently active, is there an auto-end time due?
        $autoEnd = filter_var(root_setting('maintenance_auto_end', false), FILTER_VALIDATE_BOOLEAN);
        $scheduledEndStr = root_setting('maintenance_scheduled_end');

        if ($autoEnd && $scheduledEndStr) {
            $scheduledEnd = Carbon::parse($scheduledEndStr);
            if ($scheduledEnd->lessThanOrEqualTo($now)) {
                $this->disable(null, source: 'scheduled_task');
                return [
                    'action' => 'disabled',
                    'ended_at' => $scheduledEnd->toIso8601String(),
                ];
            }
        }

        return ['action' => 'none'];
    }

    public function getHistory(int $limit = 20): Collection
    {
        return AuditLog::query()
            ->whereIn('event', [
                'maintenance_enabled',
                'maintenance_disabled',
                'maintenance_scheduled',
                'maintenance_cancelled',
                'maintenance_activated',
                'maintenance_schedule_extended',
                'maintenance_scope_toggled',
            ])
            ->with('user')
            ->latest()
            ->limit($limit)
            ->get()
            ->map(function (AuditLog $log) {
                $meta = $log->metadata ?? [];
                $isCompleted = ($log->event === 'maintenance_disabled');

                return [
                    'id' => $log->id,
                    'event' => $log->event,
                    'is_completed' => $isCompleted,
                    'timestamp' => $log->created_at,
                    'actor_name' => $log->user?->name ?? ($meta['started_by_name'] ?? ($meta['scheduled_by_name'] ?? 'System')),
                    'actor_email' => $log->user?->email,
                    'source' => $meta['source'] ?? 'platform',
                    'reason' => $meta['reason'] ?? ucfirst(str_replace('_', ' ', $log->event)),
                    'description' => $meta['description'] ?? null,
                    'duration_human' => $meta['duration_human'] ?? null,
                    'started_at' => ! empty($meta['started_at']) ? Carbon::parse($meta['started_at']) : null,
                    'ended_at' => ! empty($meta['ended_at']) ? Carbon::parse($meta['ended_at']) : ($isCompleted ? $log->created_at : null),
                    'scheduled_start' => ! empty($meta['scheduled_start']) ? Carbon::parse($meta['scheduled_start']) : null,
                    'scheduled_end' => ! empty($meta['scheduled_end']) ? Carbon::parse($meta['scheduled_end']) : null,
                    'ip_address' => $log->ip_address,
                ];
            });
    }

    private function evaluateActiveWindowStatus(?Carbon $scheduledEnd, bool $autoEnd, bool $isActive): array
    {
        if (! $isActive) {
            return [
                'type' => 'inactive',
                'label' => 'Inactive',
                'color' => '#6b7280',
                'message' => 'No active maintenance period.',
            ];
        }

        if (! $scheduledEnd) {
            return [
                'type' => 'manual',
                'label' => 'Manual Termination',
                'color' => '#f59e0b',
                'message' => 'Active until manually disabled by administrator.',
            ];
        }

        $now = Carbon::now();

        if ($now->lessThan($scheduledEnd)) {
            $remaining = $now->diffForHumans($scheduledEnd, true);
            $closeMsg = $autoEnd ? "Auto-closing in {$remaining}." : "Estimated {$remaining} remaining (Manual close).";
            return [
                'type' => 'within_window',
                'label' => $autoEnd ? 'Auto-Closing Window' : 'Scheduled Target',
                'color' => '#10b981',
                'message' => $closeMsg,
            ];
        }

        $overdue = $now->diffForHumans($scheduledEnd, true);
        return [
            'type' => 'overdue',
            'label' => 'Window Exceeded',
            'color' => '#ef4444',
            'message' => "Target window exceeded by {$overdue}.",
        ];
    }
}
