<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SecurityCenterController extends Controller
{
    public const SEVERITY_LEVELS = ['info', 'warning', 'high', 'critical'];

    public const SEVERITY_LABELS = [
        'info' => 'INFO',
        'warning' => 'WARNING',
        'high' => 'HIGH',
        'critical' => 'CRITICAL',
    ];

    public const SEVERITY_COLORS = [
        'info' => 'bg-gray-100 text-gray-800',
        'warning' => 'bg-amber-100 text-amber-800',
        'high' => 'bg-orange-100 text-orange-800',
        'critical' => 'bg-red-100 text-red-800',
    ];

    public const SEVERITY_WEIGHT = [
        'info' => 0,
        'warning' => 1,
        'high' => 2,
        'critical' => 3,
    ];

    public const SECURITY_CATEGORIES = ['authentication', 'security_events'];

    public const SECURITY_EVENTS = [
        'client_activated',
        'client_deactivated',
        'client_suspended',
        'client_created',
        'client_updated',
        'root_password_updated',
        'root_settings_updated',
    ];

    public function index(Request $request): View
    {
        Gate::authorize('viewSecurityCenter');

        $query = $this->applyFilters($request, $this->securityQuery());

        $logs = $query->latest()->paginate(50)->withQueryString();

        $tenants = Tenant::orderBy('name')->get();
        $users = User::orderBy('name')->select('id', 'name', 'email')->get();

        $metrics = $this->metrics();

        return view('platform.security.index', compact('logs', 'tenants', 'users', 'metrics'));
    }

    public function live(Request $request): JsonResponse
    {
        Gate::authorize('viewSecurityCenter');

        $query = $this->applyFilters($request, $this->securityQuery());

        $logs = $query->latest()->limit(50)->get();

        return response()->json([
            'events' => $logs->map(fn (AuditLog $log) => $this->serialize($log)),
        ]);
    }

    public function show(AuditLog $auditLog): View
    {
        Gate::authorize('viewSecurityCenter');

        $auditLog->load(['user', 'tenant']);

        $redactedMetadata = $auditLog->metadata
            ? $this->redact($auditLog->metadata)
            : null;

        return view('platform.security.show', compact('auditLog', 'redactedMetadata'));
    }

    public static function eventLabel(string $event): string
    {
        return ucwords(str_replace('_', ' ', $event));
    }

    public static function redact(array $metadata): array
    {
        $sensitiveKeys = ['password', 'passwords', 'hash', 'token', 'secret', 'session', 'remember_token', 'api_key', 'apikey'];

        return collect($metadata)
            ->reject(function ($value, $key) use ($sensitiveKeys) {
                $lower = strtolower((string) $key);
                foreach ($sensitiveKeys as $sensitive) {
                    if (str_contains($lower, $sensitive)) {
                        return true;
                    }
                }

                return false;
            })
            ->map(function ($value, $key) use ($sensitiveKeys) {
                if (! is_array($value)) {
                    return $value;
                }

                return self::redact($value);
            })
            ->all();
    }

    private function securityQuery()
    {
        return AuditLog::query()
            ->with(['user', 'tenant'])
            ->where(function ($q) {
                $q->whereIn('category', self::SECURITY_CATEGORIES)
                  ->orWhereIn('severity', ['warning', 'high', 'critical'])
                  ->orWhereIn('event', self::SECURITY_EVENTS);
            });
    }

    private function applyFilters(Request $request, $query)
    {
        if ($request->filled('event')) {
            $query->where('event', $request->event);
        }

        if ($request->filled('severity') && in_array($request->severity, self::SEVERITY_LEVELS, true)) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->tenant_id);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('ip')) {
            $query->where('ip_address', 'like', "%{$request->ip}%");
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('event', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($q2) use ($search) {
                      $q2->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  })
                  ->orWhereHas('tenant', function ($q3) use ($search) {
                      $q3->where('name', 'like', "%{$search}%");
                  })
                  ->orWhere('metadata', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    private function metrics(): array
    {
        $dayAgo = now()->subDay();

        return [
            'total' => $this->securityQuery()->count(),
            'failed_logins' => AuditLog::where('event', 'auth_login_failed')->count(),
            'successful_logins' => AuditLog::where('event', 'user_logged_in')->count(),
            'active_alerts' => AuditLog::whereIn('severity', ['high', 'critical'])
                ->where('created_at', '>=', $dayAgo)
                ->count(),
            'suspicious_activity' => AuditLog::where(function ($q) {
                $q->where('event', 'like', '%failed%')
                  ->orWhere('category', 'security_events');
            })->where('created_at', '>=', $dayAgo)->count(),
        ];
    }

    private function serialize(AuditLog $log): array
    {
        return [
            'id' => $log->id,
            'severity' => $log->severity ?? 'info',
            'severity_label' => self::SEVERITY_LABELS[$log->severity ?? 'info'] ?? 'INFO',
            'event' => $log->event,
            'event_label' => self::eventLabel($log->event),
            'category' => $log->category,
            'user' => $log->user?->name ?? 'System',
            'user_role' => $log->user ? $log->user->roleLabel() : '—',
            'tenant' => $log->tenant?->name ?? 'Platform',
            'ip_address' => $log->ip_address ?? 'N/A',
            'created_at' => $log->created_at->format('M j, Y H:i:s'),
            'target' => $log->auditable_type
                ? class_basename($log->auditable_type) . ' #' . $log->auditable_id
                : '—',
            'outcome' => $this->eventOutcome($log->event),
        ];
    }

    private function eventOutcome(string $event): string
    {
        return match (true) {
            str_contains($event, 'failed') => 'Failed',
            str_contains($event, 'deactivated'),
            str_contains($event, 'suspended') => 'Blocked',
            str_contains($event, 'logged_in'),
            str_contains($event, 'activated'),
            str_contains($event, 'updated'),
            str_contains($event, 'created') => 'Success',
            default => 'Success',
        };
    }
}
