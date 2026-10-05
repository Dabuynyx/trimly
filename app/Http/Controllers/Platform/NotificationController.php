<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\PlatformNotification;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Display the Notification Center page.
     */
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'all');

        $query = PlatformNotification::query()->forRoot();

        match ($tab) {
            'unread' => $query->active()->unread(),
            'maintenance' => $query->active()->where('type', 'maintenance'),
            'security' => $query->active()->where('type', 'security'),
            'client' => $query->active()->where('type', 'client'),
            'dismissed' => $query->dismissed(),
            default => $query->active(),
        };

        $notifications = $query->latest('id')->paginate(20)->withQueryString();

        $counts = [
            'all' => PlatformNotification::query()->forRoot()->active()->count(),
            'unread' => PlatformNotification::query()->forRoot()->active()->unread()->count(),
            'maintenance' => PlatformNotification::query()->forRoot()->active()->where('type', 'maintenance')->count(),
            'security' => PlatformNotification::query()->forRoot()->active()->where('type', 'security')->count(),
            'client' => PlatformNotification::query()->forRoot()->active()->where('type', 'client')->count(),
            'dismissed' => PlatformNotification::query()->forRoot()->dismissed()->count(),
        ];

        return view('platform.notifications.index', compact('notifications', 'tab', 'counts'));
    }

    /**
     * Get live notifications payload for the topbar bell and quick-view dropdown.
     */
    public function live(Request $request): JsonResponse
    {
        $notifications = PlatformNotification::query()
            ->forRoot()
            ->active()
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(function (PlatformNotification $n) {
                return [
                    'id' => $n->id,
                    'type' => $n->type,
                    'title' => $n->title,
                    'message' => $n->message,
                    'action_url' => $n->action_url,
                    'is_read' => $n->isRead(),
                    'created_at_human' => $n->created_at?->diffForHumans() ?? 'Just now',
                    'badge_color' => $n->typeBadgeColor(),
                ];
            });

        return response()->json([
            'unread_count' => NotificationService::getUnreadCountForRoot(),
            'latest_id' => PlatformNotification::query()->max('id') ?? 0,
            'notifications' => $notifications,
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markRead(PlatformNotification $notification): JsonResponse|RedirectResponse
    {
        $notification->markAsRead();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('status', 'Notification marked as read.');
    }

    /**
     * Mark all active notifications as read.
     */
    public function markAllRead(): JsonResponse|RedirectResponse
    {
        $count = NotificationService::markAllReadForRoot();

        if (request()->wantsJson()) {
            return response()->json(['success' => true, 'marked_count' => $count]);
        }

        return back()->with('status', 'All notifications marked as read.');
    }

    /**
     * Dismiss a single notification.
     */
    public function dismiss(PlatformNotification $notification): JsonResponse|RedirectResponse
    {
        $notification->dismiss();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('status', 'Notification dismissed.');
    }

    /**
     * Dismiss all active notifications.
     */
    public function dismissAll(): JsonResponse|RedirectResponse
    {
        $count = NotificationService::dismissAllForRoot();

        if (request()->wantsJson()) {
            return response()->json(['success' => true, 'dismissed_count' => $count]);
        }

        return back()->with('status', 'All notifications dismissed.');
    }
}
