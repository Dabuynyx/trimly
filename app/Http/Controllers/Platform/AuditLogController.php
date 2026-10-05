<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public const CATEGORY_LABELS = [
        'authentication' => 'Authentication',
        'platform_administration' => 'Platform Administration',
        'client_management' => 'Client Management',
        'tenant_activity' => 'Tenant Activity',
        'user_management' => 'User Management',
        'settings_and_configuration' => 'Settings & Configuration',
        'security_events' => 'Security Events',
        'data_changes' => 'Data Changes',
        'system_events' => 'System Events',
    ];

    public const CATEGORY_COLORS = [
        'authentication' => 'bg-blue-100 text-blue-800',
        'platform_administration' => 'bg-purple-100 text-purple-800',
        'client_management' => 'bg-indigo-100 text-indigo-800',
        'tenant_activity' => 'bg-emerald-100 text-emerald-800',
        'user_management' => 'bg-green-100 text-green-800',
        'settings_and_configuration' => 'bg-gray-100 text-gray-800',
        'security_events' => 'bg-red-100 text-red-800',
        'data_changes' => 'bg-slate-100 text-slate-800',
        'system_events' => 'bg-cyan-100 text-cyan-800',
    ];

    public const CATEGORY_ORDER = [
        'authentication',
        'platform_administration',
        'client_management',
        'tenant_activity',
        'user_management',
        'settings_and_configuration',
        'security_events',
        'data_changes',
        'system_events',
    ];

    public function index(Request $request): View
    {
        $query = AuditLog::query()->with('user', 'tenant');

        if ($request->filled('event')) {
            $query->where('event', $request->event);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->tenant_id);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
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

        $logs = $query->latest()->paginate(50);

        $tenants = Tenant::all();

        $metrics = [
            'total' => AuditLog::query()->count(),
            'recent_24h' => AuditLog::query()->where('created_at', '>=', now()->subDay())->count(),
            'logins' => AuditLog::query()->where('event', 'user_logged_in')->count(),
            'platform_actions' => AuditLog::query()->where('tenant_id', null)->count(),
            'tenant_actions' => AuditLog::query()->whereNotNull('tenant_id')->count(),
            'security_alerts' => AuditLog::query()->where('category', 'security_events')->count(),
        ];

        $categories = AuditLog::query()
            ->select('category', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->mapWithKeys(fn ($item) => [$item->category => $item->total]);

        $categories = collect(self::CATEGORY_ORDER)
            ->mapWithKeys(fn ($category) => [$category => $categories[$category] ?? 0]);

        $recentLogs = AuditLog::query()
            ->with('user', 'tenant')
            ->latest()
            ->limit(20)
            ->get();

        return view('platform.audit.index', compact('logs', 'tenants', 'metrics', 'categories', 'recentLogs'));
    }

    public function show(AuditLog $auditLog): View
    {
        $auditLog->load('user', 'tenant');

        return view('platform.audit.show', compact('auditLog'));
    }

    public function live(Request $request): \Illuminate\Http\JsonResponse
    {
        $afterId = $request->integer('after_id', 0);
        $query = AuditLog::query()->with('user', 'tenant');

        if ($afterId > 0) {
            $query->where('id', '>', $afterId);
        }

        $logs = $query->latest()->limit(25)->get();

        $metrics = [
            'total' => AuditLog::query()->count(),
            'recent_24h' => AuditLog::query()->where('created_at', '>=', now()->subDay())->count(),
            'logins' => AuditLog::query()->where('event', 'user_logged_in')->count(),
            'platform_actions' => AuditLog::query()->where('tenant_id', null)->count(),
            'tenant_actions' => AuditLog::query()->whereNotNull('tenant_id')->count(),
            'security_alerts' => AuditLog::query()->where('category', 'security_events')->count(),
        ];

        return response()->json([
            'latest_id' => AuditLog::query()->max('id') ?? 0,
            'metrics' => $metrics,
            'events' => $logs->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'created_at' => $log->created_at->format('M j, Y H:i'),
                'created_at_human' => $log->created_at->diffForHumans(),
                'category' => $log->category,
                'category_label' => self::CATEGORY_LABELS[$log->category] ?? ucfirst(str_replace('_', ' ', $log->category)),
                'category_color' => self::CATEGORY_COLORS[$log->category] ?? 'bg-gray-100 text-gray-800',
                'event' => $log->event,
                'event_label' => ucfirst(str_replace('_', ' ', $log->event)),
                'user' => $log->user?->name ?? 'System',
                'role' => $log->user ? $log->user->roleLabel() : '—',
                'tenant' => $log->tenant?->name ?? 'Platform',
                'ip_address' => $log->ip_address ?? 'N/A',
                'show_url' => route('platform.audit.show', $log),
            ]),
        ]);
    }
}
