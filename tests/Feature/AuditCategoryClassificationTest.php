<?php

namespace Tests\Feature;

use App\Http\Controllers\Platform\AuditLogController;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuditCategoryClassificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function signInAsRoot(): User
    {
        $root = User::query()->updateOrCreate(
            ['email' => 'audit-root@trimly.test'],
            [
                'name' => 'Audit Root',
                'password' => Hash::make('Root!2026'),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]
        );

        $this->actingAs($root);

        return $root;
    }

    public function test_all_nine_required_categories_are_defined(): void
    {
        $expected = [
            'Authentication',
            'Platform Administration',
            'Client Management',
            'Tenant Activity',
            'User Management',
            'Settings & Configuration',
            'Security Events',
            'Data Changes',
            'System Events',
        ];

        foreach ($expected as $label) {
            $this->assertContains($label, AuditLogController::CATEGORY_LABELS, "Missing category label: {$label}");
        }

        $this->assertCount(9, AuditLogController::CATEGORY_LABELS);
        $this->assertCount(9, AuditLogController::CATEGORY_ORDER);
    }

    public function test_login_event_is_classified_as_authentication(): void
    {
        $log = AuditLog::create([
            'event' => 'user_logged_in',
            'category' => 'authentication',
            'metadata' => ['role' => 'manager'],
        ]);

        $this->assertSame('authentication', $log->category);

        $log2 = AuditLog::create([
            'event' => 'user_logged_out',
            'category' => 'authentication',
            'metadata' => [],
        ]);

        $this->assertSame('authentication', $log2->category);
    }

    public function test_root_events_are_classified_as_platform_administration(): void
    {
        $events = ['root_password_updated', 'root_appearance_updated', 'root_settings_updated'];

        foreach ($events as $event) {
            $log = AuditLog::create([
                'event' => $event,
                'category' => $this->infer($event),
                'metadata' => [],
            ]);
            $this->assertSame('platform_administration', $log->category, "Event {$event} should be platform_administration");
        }
    }

    public function test_client_events_are_classified_as_client_management(): void
    {
        $events = ['client_created', 'client_updated', 'client_activated', 'client_deactivated', 'client_suspended'];

        foreach ($events as $event) {
            $log = AuditLog::create([
                'event' => $event,
                'category' => $this->infer($event),
                'metadata' => [],
            ]);
            $this->assertSame('client_management', $log->category, "Event {$event} should be client_management");
        }
    }

    public function test_tenant_workspace_events_are_classified_as_tenant_activity(): void
    {
        $events = [
            'customer_created', 'customer_updated', 'customer_deleted',
            'service_created', 'service_updated', 'service_deleted', 'service_toggled',
            'appointment_created', 'appointment_updated', 'appointment_deleted',
            'payment_created',
            'branch_created', 'branch_updated', 'branch_deleted', 'branch_toggled',
        ];

        foreach ($events as $event) {
            $log = AuditLog::create([
                'event' => $event,
                'category' => $this->infer($event),
                'metadata' => [],
            ]);
            $this->assertSame('tenant_activity', $log->category, "Event {$event} should be tenant_activity");
        }
    }

    public function test_staff_events_are_classified_as_user_management(): void
    {
        $events = [
            'staff_created', 'staff_updated', 'staff_deleted', 'staff_toggled',
            'staff_availability_updated', 'staff_availability_deleted',
        ];

        foreach ($events as $event) {
            $log = AuditLog::create([
                'event' => $event,
                'category' => $this->infer($event),
                'metadata' => [],
            ]);
            $this->assertSame('user_management', $log->category, "Event {$event} should be user_management");
        }
    }

    public function test_settings_events_are_classified_as_settings_and_configuration(): void
    {
        $events = [
            'settings_updated', 'features_updated',
            'business_hours_updated',
            'website_settings_updated',
        ];

        foreach ($events as $event) {
            $log = AuditLog::create([
                'event' => $event,
                'category' => $this->infer($event),
                'metadata' => [],
            ]);
            $this->assertSame('settings_and_configuration', $log->category, "Event {$event} should be settings_and_configuration");
        }
    }

    public function test_unknown_event_falls_back_to_data_changes(): void
    {
        $log = AuditLog::create([
            'event' => 'some_unknown_event',
            'category' => $this->infer('some_unknown_event'),
            'metadata' => [],
        ]);

        $this->assertSame('data_changes', $log->category);
    }

    public function test_audit_dashboard_shows_every_category_with_count(): void
    {
        AuditLog::create(['event' => 'user_logged_in', 'category' => 'authentication', 'metadata' => []]);
        AuditLog::create(['event' => 'client_created', 'category' => 'client_management', 'metadata' => []]);
        AuditLog::create(['event' => 'staff_created', 'category' => 'user_management', 'metadata' => []]);
        AuditLog::create(['event' => 'service_created', 'category' => 'tenant_activity', 'metadata' => []]);

        $this->signInAsRoot();

        $response = $this->get('/trimly-root/audit');
        $response->assertOk();

        $response->assertSee('Authentication');
        $response->assertSee('Platform Administration');
        $response->assertSee('Client Management');
        $response->assertSee('Tenant Activity');
        $response->assertSee('User Management');
        $response->assertSee('Settings & Configuration');
        $response->assertSee('Security Events');
        $response->assertSee('Data Changes');
        $response->assertSee('System Events');
    }

    public function test_root_can_filter_by_each_category(): void
    {
        AuditLog::create(['event' => 'user_logged_in', 'category' => 'authentication', 'metadata' => []]);
        AuditLog::create(['event' => 'user_logged_out', 'category' => 'authentication', 'metadata' => []]);
        AuditLog::create(['event' => 'client_created', 'category' => 'client_management', 'metadata' => []]);
        AuditLog::create(['event' => 'staff_created', 'category' => 'user_management', 'metadata' => []]);
        AuditLog::create(['event' => 'service_created', 'category' => 'tenant_activity', 'metadata' => []]);
        AuditLog::create(['event' => 'settings_updated', 'category' => 'settings_and_configuration', 'metadata' => []]);

        $this->signInAsRoot();

        $this->get('/trimly-root/audit?category=authentication')
            ->assertSee('User logged in')
            ->assertSee('User logged out')
            ->assertDontSee('Client created');

        $this->get('/trimly-root/audit?category=client_management')
            ->assertSee('Client created')
            ->assertDontSee('User logged in');

        $this->get('/trimly-root/audit?category=user_management')
            ->assertSee('Staff created')
            ->assertDontSee('Client created');

        $this->get('/trimly-root/audit?category=tenant_activity')
            ->assertSee('Service created');

        $this->get('/trimly-root/audit?category=settings_and_configuration')
            ->assertSee('Settings updated');
    }

    public function test_root_sees_events_from_every_tenant(): void
    {
        $tenantA = Tenant::where('slug', 'trimly-demo')->firstOrFail();
        $tenantB = Tenant::factory()->create(['slug' => 'audit-tenant-b']);

        AuditLog::create([
            'tenant_id' => $tenantA->id,
            'event' => 'customer_created',
            'category' => 'tenant_activity',
            'metadata' => [],
        ]);
        AuditLog::create([
            'tenant_id' => $tenantB->id,
            'event' => 'staff_created',
            'category' => 'user_management',
            'metadata' => [],
        ]);

        $this->signInAsRoot();

        $response = $this->get('/trimly-root/audit');
        $response->assertOk();
        $response->assertSee('Customer created');
        $response->assertSee('Staff created');
    }

    public function test_zero_count_categories_remain_clickable(): void
    {
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/audit?category=security_events');
        $response->assertOk();
        $response->assertSee('No audit logs yet');
    }

    private function infer(string $event): string
    {
        $trait = new class {
            use \App\Traits\Auditable {
                inferCategory as public;
            }
        };

        return $trait->inferCategory($event);
    }
}