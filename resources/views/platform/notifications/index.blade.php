@extends('platform.layouts.app')

@section('title', 'Notification Center')
@section('eyebrow', 'NOTIFICATIONS')
@section('heading', 'Notification Center')

@section('content')
<div class="dashboard-shell" style="max-width: 1200px; margin: 0 auto; padding: 24px 0;">

    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 24px;">
        <div>
            <h2 style="font-size: 22px; font-weight: 750; margin: 0 0 6px; color: #111827;">Platform Notifications</h2>
            <p style="margin: 0; font-size: 14px; color: #6b7280;">Actionable platform-wide alerts, maintenance lifecycle events, and security notices.</p>
        </div>
        <div style="display: flex; gap: 10px; align-items: center;">
            @if ($counts['unread'] > 0)
                <form method="POST" action="{{ route('platform.notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="button button-secondary" style="font-size: 13px; font-weight: 600; padding: 8px 14px;">
                        <span>✓</span> Mark All as Read
                    </button>
                </form>
            @endif

            @if ($counts['all'] > 0 && $tab !== 'dismissed')
                <form method="POST" action="{{ route('platform.notifications.dismiss-all') }}" onsubmit="return confirm('Dismiss all active notifications? You can still view them in Dismissed History.')">
                    @csrf
                    <button type="submit" class="button button-secondary" style="font-size: 13px; font-weight: 600; padding: 8px 14px; color: #991b1b; border-color: #fca5a5;">
                        <span>×</span> Dismiss All
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Tabs --}}
    <div style="display: flex; gap: 8px; border-bottom: 1px solid #e5e7eb; margin-bottom: 24px; overflow-x: auto; padding-bottom: 2px;">
        <a href="{{ route('platform.notifications.index', ['tab' => 'all']) }}" 
           style="display: flex; align-items: center; gap: 8px; padding: 10px 16px; font-size: 13px; font-weight: 650; text-decoration: none; border-bottom: 2px solid {{ $tab === 'all' ? 'var(--primary)' : 'transparent' }}; color: {{ $tab === 'all' ? 'var(--primary)' : '#6b7280' }};">
            All Active
            <span style="background: {{ $tab === 'all' ? 'var(--primary)' : '#e5e7eb' }}; color: {{ $tab === 'all' ? '#fff' : '#374151' }}; font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 999px;">{{ $counts['all'] }}</span>
        </a>

        <a href="{{ route('platform.notifications.index', ['tab' => 'unread']) }}" 
           style="display: flex; align-items: center; gap: 8px; padding: 10px 16px; font-size: 13px; font-weight: 650; text-decoration: none; border-bottom: 2px solid {{ $tab === 'unread' ? 'var(--primary)' : 'transparent' }}; color: {{ $tab === 'unread' ? 'var(--primary)' : '#6b7280' }};">
            Unread
            @if ($counts['unread'] > 0)
                <span style="background: #2563eb; color: #ffffff; font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 999px;">{{ $counts['unread'] }}</span>
            @else
                <span style="background: #e5e7eb; color: #374151; font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 999px;">0</span>
            @endif
        </a>

        <a href="{{ route('platform.notifications.index', ['tab' => 'maintenance']) }}" 
           style="display: flex; align-items: center; gap: 8px; padding: 10px 16px; font-size: 13px; font-weight: 650; text-decoration: none; border-bottom: 2px solid {{ $tab === 'maintenance' ? 'var(--primary)' : 'transparent' }}; color: {{ $tab === 'maintenance' ? 'var(--primary)' : '#6b7280' }};">
            Maintenance
            <span style="background: #e5e7eb; color: #374151; font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 999px;">{{ $counts['maintenance'] }}</span>
        </a>

        <a href="{{ route('platform.notifications.index', ['tab' => 'security']) }}" 
           style="display: flex; align-items: center; gap: 8px; padding: 10px 16px; font-size: 13px; font-weight: 650; text-decoration: none; border-bottom: 2px solid {{ $tab === 'security' ? 'var(--primary)' : 'transparent' }}; color: {{ $tab === 'security' ? 'var(--primary)' : '#6b7280' }};">
            Security
            <span style="background: #e5e7eb; color: #374151; font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 999px;">{{ $counts['security'] }}</span>
        </a>

        <a href="{{ route('platform.notifications.index', ['tab' => 'client']) }}" 
           style="display: flex; align-items: center; gap: 8px; padding: 10px 16px; font-size: 13px; font-weight: 650; text-decoration: none; border-bottom: 2px solid {{ $tab === 'client' ? 'var(--primary)' : 'transparent' }}; color: {{ $tab === 'client' ? 'var(--primary)' : '#6b7280' }};">
            Clients
            <span style="background: #e5e7eb; color: #374151; font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 999px;">{{ $counts['client'] }}</span>
        </a>

        <a href="{{ route('platform.notifications.index', ['tab' => 'dismissed']) }}" 
           style="display: flex; align-items: center; gap: 8px; padding: 10px 16px; font-size: 13px; font-weight: 650; text-decoration: none; border-bottom: 2px solid {{ $tab === 'dismissed' ? 'var(--primary)' : 'transparent' }}; color: {{ $tab === 'dismissed' ? 'var(--primary)' : '#6b7280' }};">
            Dismissed History
            <span style="background: #e5e7eb; color: #374151; font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 999px;">{{ $counts['dismissed'] }}</span>
        </a>
    </div>

    {{-- Notification List --}}
    @if ($notifications->isEmpty())
        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 64px 24px; text-align: center;">
            <div style="font-size: 36px; margin-bottom: 12px;">🔔</div>
            <h3 style="font-size: 16px; font-weight: 700; color: #111827; margin: 0 0 6px;">No notifications found</h3>
            <p style="font-size: 13px; color: #6b7280; margin: 0;">
                @if ($tab === 'unread')
                    You are completely caught up! No unread notifications.
                @elseif ($tab === 'dismissed')
                    No dismissed notifications in history.
                @else
                    There are currently no notifications matching this filter.
                @endif
            </p>
        </div>
    @else
        <div style="display: flex; flex-direction: column; gap: 12px;">
            @foreach ($notifications as $notification)
                <div class="notification-card" style="background: {{ $notification->isRead() ? '#ffffff' : '#f0f7ff' }}; border: 1px solid {{ $notification->isRead() ? '#e5e7eb' : '#bfdbfe' }}; border-left: 4px solid {{ $notification->typeBadgeColor() }}; border-radius: 10px; padding: 16px 20px; display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; transition: box-shadow 0.15s ease;">
                    <div style="display: flex; align-items: flex-start; gap: 14px; flex: 1;">
                        <div style="font-size: 20px; line-height: 1; padding-top: 2px;">
                            {{ $notification->typeIcon() }}
                        </div>
                        <div style="flex: 1;">
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px; flex-wrap: wrap;">
                                <span style="font-size: 11px; font-weight: 750; text-transform: uppercase; letter-spacing: 0.5px; background: {{ $notification->typeBadgeColor() }}15; color: {{ $notification->typeBadgeColor() }}; padding: 2px 8px; border-radius: 4px;">
                                    {{ $notification->type }}
                                </span>

                                @if (! $notification->isRead())
                                    <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #2563eb;" title="Unread"></span>
                                @endif

                                <span style="font-size: 12px; color: #9ca3af;" title="{{ $notification->created_at?->toIso8601String() }}">
                                    {{ $notification->created_at?->diffForHumans() }}
                                </span>
                            </div>

                            <h4 style="margin: 0 0 6px; font-size: 15px; font-weight: 700; color: #111827;">
                                {{ $notification->title }}
                            </h4>

                            <p style="margin: 0; font-size: 13px; color: #4b5563; line-height: 1.5;">
                                {{ $notification->message }}
                            </p>

                            @if ($notification->action_url)
                                <div style="margin-top: 10px;">
                                    <a href="{{ $notification->action_url }}" style="font-size: 12px; font-weight: 700; color: var(--primary); text-decoration: none;">
                                        View Details &rarr;
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div style="display: flex; align-items: center; gap: 8px; flex-shrink: 0;">
                        @if (! $notification->isRead())
                            <form method="POST" action="{{ route('platform.notifications.read', $notification) }}">
                                @csrf
                                <button type="submit" class="button button-secondary" style="font-size: 12px; padding: 4px 10px; font-weight: 600;" title="Mark as read">
                                    Mark Read
                                </button>
                            </form>
                        @endif

                        @if (! $notification->isDismissed())
                            <form method="POST" action="{{ route('platform.notifications.dismiss', $notification) }}">
                                @csrf
                                <button type="submit" style="background: transparent; border: 1px solid #e5e7eb; border-radius: 6px; cursor: pointer; color: #6b7280; font-size: 16px; width: 30px; height: 30px; display: grid; place-items: center; transition: all 0.15s ease;" title="Dismiss notification">
                                    &times;
                                </button>
                            </form>
                        @else
                            <span style="font-size: 11px; font-weight: 600; color: #9ca3af; background: #f3f4f6; padding: 4px 8px; border-radius: 4px;">
                                Dismissed
                            </span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div style="margin-top: 24px;">
            {{ $notifications->links() }}
        </div>
    @endif

</div>
@endsection
