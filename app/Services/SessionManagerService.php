<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SessionManagerService
{
    /**
     * Get all active sessions for a user with parsed device and browser info.
     */
    public function getActiveSessions(User $user, string $currentSessionId): Collection
    {
        $sessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderBy('last_activity', 'desc')
            ->get();

        return $sessions->map(function ($session) use ($currentSessionId) {
            $parsed = $this->parseUserAgent((string) $session->user_agent);
            $lastActive = Carbon::createFromTimestamp($session->last_activity);

            return (object) [
                'id' => $session->id,
                'ip_address' => $session->ip_address ?? 'Unknown IP',
                'user_agent' => $session->user_agent,
                'browser' => $parsed['browser'],
                'platform' => $parsed['platform'],
                'device_type' => $parsed['device_type'],
                'device_icon' => $parsed['device_icon'],
                'is_current' => ($session->id === $currentSessionId),
                'last_activity_time' => $lastActive->diffForHumans(),
                'last_activity_formatted' => $lastActive->format('M j, Y H:i:s'),
                'raw_timestamp' => $session->last_activity,
            ];
        });
    }

    /**
     * Revoke a specific session for a user.
     * Prevents revoking the active current session to avoid self-lockout.
     */
    public function revokeSession(User $user, string $sessionId, string $currentSessionId): bool
    {
        if ($sessionId === $currentSessionId) {
            return false;
        }

        $deleted = DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', $sessionId)
            ->delete();

        return $deleted > 0;
    }

    /**
     * Revoke all sessions for a user except the current active session.
     */
    public function revokeOtherSessions(User $user, string $currentSessionId): int
    {
        return DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentSessionId)
            ->delete();
    }

    /**
     * Parse User Agent into Browser, Platform (OS), and Device Type.
     */
    public function parseUserAgent(string $userAgent): array
    {
        $ua = $userAgent;

        // Platform detection
        $platform = 'Unknown OS';
        if (preg_match('/macintosh|mac os x/i', $ua)) {
            $platform = 'macOS';
        } elseif (preg_match('/windows|win32/i', $ua)) {
            $platform = 'Windows';
        } elseif (preg_match('/iphone|ipad|ipod/i', $ua)) {
            $platform = 'iOS';
        } elseif (preg_match('/android/i', $ua)) {
            $platform = 'Android';
        } elseif (preg_match('/linux/i', $ua)) {
            $platform = 'Linux';
        }

        // Device type detection
        $deviceType = 'Desktop';
        $icon = '💻';
        if (preg_match('/mobile/i', $ua) || preg_match('/iphone|android/i', $ua)) {
            $deviceType = 'Mobile';
            $icon = '📱';
        } elseif (preg_match('/ipad|tablet/i', $ua)) {
            $deviceType = 'Tablet';
            $icon = '📟';
        }

        // Browser detection (order matters!)
        $browser = 'Unknown Browser';
        if (preg_match('/edg([ea]|ios)?\/([0-9.]+)/i', $ua)) {
            $browser = 'Microsoft Edge';
        } elseif (preg_match('/chrome|crios/i', $ua) && ! preg_match('/edg|opr/i', $ua)) {
            $browser = 'Google Chrome';
        } elseif (preg_match('/safari/i', $ua) && ! preg_match('/chrome|crios|android/i', $ua)) {
            $browser = 'Safari';
        } elseif (preg_match('/firefox|fxios/i', $ua)) {
            $browser = 'Firefox';
        } elseif (preg_match('/opr\//i', $ua)) {
            $browser = 'Opera';
        }

        return [
            'browser' => $browser,
            'platform' => $platform,
            'device_type' => $deviceType,
            'device_icon' => $icon,
        ];
    }
}
