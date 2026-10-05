<?php

namespace Tests\Feature;

use App\Models\PlatformNotification;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MaintenanceModeService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'email' => 'root@trimly.test',
            'role' => 'root',
            'tenant_id' => null,
            'is_active' => true,
        ]);

        $tenant = Tenant::factory()->create(['status' => 'active']);
        $this->regularUser = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'staff',
        ]);
    }

    public function test_platform_notification_model_and_service_creation(): void
    {
        $notification = NotificationService::notifyRoot(
            title: 'Test Notification',
            message: 'This is a test notification message.',
            type: 'system',
            actionUrl: '/trimly-root/settings',
            metadata: ['foo' => 'bar']
        );

        $this->assertDatabaseHas('platform_notifications', [
            'id' => $notification->id,
            'title' => 'Test Notification',
            'type' => 'system',
            'tenant_id' => null,
            'read_at' => null,
            'dismissed_at' => null,
        ]);

        $this->assertFalse($notification->isRead());
        $this->assertFalse($notification->isDismissed());
        $this->assertEquals(1, NotificationService::getUnreadCountForRoot());
    }

    public function test_reading_does_not_dismiss_notification(): void
    {
        $notification = NotificationService::notifyRoot(
            title: 'Read Lifecycle Test',
            message: 'Reading a notification must not dismiss it.',
            type: 'maintenance'
        );

        $this->assertFalse($notification->isRead());
        $this->assertFalse($notification->isDismissed());

        $notification->markAsRead();
        $notification->refresh();

        $this->assertTrue($notification->isRead());
        $this->assertFalse($notification->isDismissed());
        $this->assertEquals(0, NotificationService::getUnreadCountForRoot());

        // Still active in active list even when read
        $activeList = NotificationService::getActiveForRoot();
        $this->assertTrue($activeList->contains('id', $notification->id));
    }

    public function test_dismissing_removes_from_active_list_but_keeps_in_dismissed(): void
    {
        $notification = NotificationService::notifyRoot(
            title: 'Dismiss Lifecycle Test',
            message: 'Dismissing notification removes from active but keeps in history.',
            type: 'security'
        );

        $notification->dismiss();
        $notification->refresh();

        $this->assertTrue($notification->isDismissed());

        $activeList = NotificationService::getActiveForRoot();
        $this->assertFalse($activeList->contains('id', $notification->id));

        $dismissedList = PlatformNotification::query()->dismissed()->get();
        $this->assertTrue($dismissedList->contains('id', $notification->id));
    }

    public function test_guest_or_tenant_user_cannot_access_platform_notifications(): void
    {
        // Unauthenticated
        $this->get(route('platform.notifications.index'))
            ->assertRedirect(route('workspace.login'));

        $this->getJson(route('platform.notifications.live'))
            ->assertUnauthorized();

        // Tenant regular user
        $this->actingAs($this->regularUser)
            ->get(route('platform.notifications.index'))
            ->assertForbidden();

        $this->actingAs($this->regularUser)
            ->getJson(route('platform.notifications.live'))
            ->assertForbidden();
    }

    public function test_admin_can_access_notifications_index_with_tabs(): void
    {
        NotificationService::notifyRoot('Active Unread', 'Unread msg', 'maintenance');
        $readNotif = NotificationService::notifyRoot('Active Read', 'Read msg', 'security');
        $readNotif->markAsRead();
        $dismissedNotif = NotificationService::notifyRoot('Dismissed', 'Dismissed msg', 'client');
        $dismissedNotif->dismiss();

        $response = $this->actingAs($this->admin)
            ->get(route('platform.notifications.index'));

        $response->assertOk();
        $response->assertSee('Active Unread');
        $response->assertSee('Active Read');
        $response->assertDontSee('Dismissed msg');

        // Test tabs
        $this->actingAs($this->admin)
            ->get(route('platform.notifications.index', ['tab' => 'unread']))
            ->assertOk()
            ->assertSee('Active Unread')
            ->assertDontSee('Active Read');

        $this->actingAs($this->admin)
            ->get(route('platform.notifications.index', ['tab' => 'dismissed']))
            ->assertOk()
            ->assertSee('Dismissed msg')
            ->assertDontSee('Active Unread');
    }

    public function test_live_endpoint_returns_json_payload(): void
    {
        $notif = NotificationService::notifyRoot('Live Alert', 'Live message', 'maintenance');

        $response = $this->actingAs($this->admin)
            ->getJson(route('platform.notifications.live'));

        $response->assertOk();
        $response->assertJsonStructure([
            'unread_count',
            'latest_id',
            'notifications' => [
                '*' => ['id', 'type', 'title', 'message', 'action_url', 'is_read', 'created_at_human', 'badge_color']
            ]
        ]);
        $this->assertEquals(1, $response->json('unread_count'));
    }

    public function test_mark_as_read_and_mark_all_read_endpoints(): void
    {
        $n1 = NotificationService::notifyRoot('N1', 'Msg 1', 'system');
        $n2 = NotificationService::notifyRoot('N2', 'Msg 2', 'system');

        $this->actingAs($this->admin)
            ->postJson(route('platform.notifications.read', $n1))
            ->assertOk();

        $this->assertTrue($n1->fresh()->isRead());
        $this->assertFalse($n2->fresh()->isRead());

        $this->actingAs($this->admin)
            ->postJson(route('platform.notifications.read-all'))
            ->assertOk();

        $this->assertTrue($n2->fresh()->isRead());
        $this->assertEquals(0, NotificationService::getUnreadCountForRoot());
    }

    public function test_dismiss_and_dismiss_all_endpoints(): void
    {
        $n1 = NotificationService::notifyRoot('N1', 'Msg 1', 'system');
        $n2 = NotificationService::notifyRoot('N2', 'Msg 2', 'system');

        $this->actingAs($this->admin)
            ->postJson(route('platform.notifications.dismiss', $n1))
            ->assertOk();

        $this->assertTrue($n1->fresh()->isDismissed());
        $this->assertFalse($n2->fresh()->isDismissed());

        $this->actingAs($this->admin)
            ->postJson(route('platform.notifications.dismiss-all'))
            ->assertOk();

        $this->assertTrue($n2->fresh()->isDismissed());
    }

    public function test_maintenance_actions_emit_platform_notifications(): void
    {
        $service = app(MaintenanceModeService::class);

        // 1. Enable immediately
        $service->enableImmediately('Emergency fix', 'Critical vulnerability patch', user: $this->admin);

        $this->assertDatabaseHas('platform_notifications', [
            'type' => 'maintenance',
            'title' => 'Maintenance Mode Activated',
        ]);

        // 2. Disable
        $service->disable(user: $this->admin);

        $this->assertDatabaseHas('platform_notifications', [
            'type' => 'maintenance',
            'title' => 'Maintenance Mode Disabled',
        ]);

        // 3. Schedule
        $scheduledStart = Carbon::now()->addHours(3)->toIso8601String();
        $service->schedule('Major upgrade', 'Database reindexing', $scheduledStart, user: $this->admin);

        $this->assertDatabaseHas('platform_notifications', [
            'type' => 'maintenance',
            'title' => 'Maintenance Window Scheduled',
        ]);

        // 4. Cancel
        $service->cancelSchedule(user: $this->admin);

        $this->assertDatabaseHas('platform_notifications', [
            'type' => 'maintenance',
            'title' => 'Scheduled Maintenance Cancelled',
        ]);
    }
}
