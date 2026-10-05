<?php

namespace App\Services;

use App\Models\PlatformNotification;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class NotificationService
{
    /**
     * Emit a platform-wide ROOT notification.
     */
    public static function notifyRoot(
        string $title,
        string $message,
        string $type = 'system',
        ?string $actionUrl = null,
        array $metadata = [],
        ?int $userId = null
    ): PlatformNotification {
        return PlatformNotification::create([
            'user_id' => $userId,
            'tenant_id' => null, // ROOT platform scope
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'read_at' => null,
            'dismissed_at' => null,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Emit a tenant-scoped notification.
     */
    public static function notifyTenant(
        int $tenantId,
        string $title,
        string $message,
        string $type = 'appointment',
        ?string $actionUrl = null,
        array $metadata = [],
        ?int $userId = null
    ): PlatformNotification {
        return PlatformNotification::create([
            'user_id' => $userId,
            'tenant_id' => $tenantId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'read_at' => null,
            'dismissed_at' => null,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Get unread & active notification count for ROOT.
     */
    public static function getUnreadCountForRoot(?int $userId = null): int
    {
        return PlatformNotification::query()
            ->forRoot()
            ->forUser($userId)
            ->active()
            ->unread()
            ->count();
    }

    /**
     * Get active notifications for ROOT.
     */
    public static function getActiveForRoot(?int $userId = null, int $limit = 15): Collection
    {
        return PlatformNotification::query()
            ->forRoot()
            ->forUser($userId)
            ->active()
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Mark all active notifications as read for ROOT.
     */
    public static function markAllReadForRoot(?int $userId = null): int
    {
        return PlatformNotification::query()
            ->forRoot()
            ->forUser($userId)
            ->active()
            ->unread()
            ->update(['read_at' => Carbon::now()]);
    }

    /**
     * Dismiss all active notifications for ROOT.
     */
    public static function dismissAllForRoot(?int $userId = null): int
    {
        return PlatformNotification::query()
            ->forRoot()
            ->forUser($userId)
            ->active()
            ->update(['dismissed_at' => Carbon::now()]);
    }
}
