<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\RootSetting;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use App\Services\MaintenanceModeService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RootSetting::query()->updateOrCreate(
            ['key' => 'general_maintenance_mode'],
            ['value' => false]
        );
    }

    protected function enableMaintenance(): void
    {
        RootSetting::query()->updateOrCreate(
            ['key' => 'general_maintenance_mode'],
            ['value' => true]
        );
    }

    protected function disableMaintenance(): void
    {
        RootSetting::query()->updateOrCreate(
            ['key' => 'general_maintenance_mode'],
            ['value' => false]
        );
    }

    protected function seedDemoTenant(string $slug = 'trimly-demo', string $name = 'Trimly Demo Tenant'): Tenant
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::where('slug', 'trimly-demo')->first();

        if ($slug !== 'trimly-demo') {
            $tenant = Tenant::create([
                'slug' => $slug,
                'name' => $name,
                'domain' => null,
                'settings' => ['brand_name' => $name],
                'is_active' => true,
                'status' => 'active',
            ]);

            $branch = Branch::create([
                'tenant_id' => $tenant->id,
                'slug' => 'main-branch',
                'name' => 'Main Branch',
                'address' => '123 Test Street',
                'phone' => '+1 (555) 010-0000',
                'settings' => ['currency' => 'USD', 'timezone' => 'Asia/Amman'],
                'is_active' => true,
            ]);

            User::create([
                'name' => $name . ' Manager',
                'email' => $slug . '@trimly.test',
                'password' => bcrypt('Password!2026'),
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'role' => 'manager',
                'is_active' => true,
            ]);

            foreach (['branches', 'customers', 'services', 'staff', 'appointments', 'online_booking', 'payments', 'reports', 'website', 'notifications'] as $feature) {
                TenantFeature::firstOrCreate(
                    ['tenant_id' => $tenant->id, 'feature' => $feature],
                    ['enabled' => true]
                );
            }
        }

        return $tenant;
    }

    protected function signInAsTenant(string $slug, string $email): User
    {
        $user = User::where('email', $email)->first();

        $this->actingAs($user);

        return $user;
    }

    protected function signInAsRoot(): User
    {
        $root = User::query()->updateOrCreate(
            ['email' => 'maintenance-root@trimly.test'],
            [
                'name' => 'Maintenance Root',
                'password' => bcrypt('Root!2026'),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]
        );

        $this->actingAs($root);

        return $root;
    }

    public function test_active_tenant_access_works_when_maintenance_mode_is_off(): void
    {
        $this->disableMaintenance();
        $this->seedDemoTenant();
        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');

        $this->get('/dashboard')->assertOk();
        $this->get('/branches')->assertOk();
        $this->get('/staff')->assertOk();
        $this->get('/customers')->assertOk();
        $this->get('/services')->assertOk();
        $this->get('/appointments')->assertOk();
        $this->get('/payments')->assertOk();
        $this->get('/reports')->assertOk();
    }

    public function test_all_tenants_are_blocked_when_maintenance_mode_is_on(): void
    {
        $this->seedDemoTenant();
        $demo2 = $this->seedDemoTenant('trimly-demo2', 'Trimly Demo 2 Tenant');

        $this->enableMaintenance();

        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');
        $this->get('/dashboard')->assertStatus(503);

        $this->signInAsTenant('trimly-demo2', 'trimly-demo2@trimly.test');
        $this->get('/dashboard')->assertStatus(503);
    }

    public function test_already_authenticated_tenant_user_is_blocked_after_maintenance_enabled(): void
    {
        $this->disableMaintenance();
        $this->seedDemoTenant();
        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');

        $this->get('/dashboard')->assertOk();

        $this->enableMaintenance();

        $this->get('/dashboard')->assertStatus(503);
        $this->get('/branches')->assertStatus(503);
        $this->get('/staff')->assertStatus(503);
        $this->get('/customers')->assertStatus(503);
        $this->get('/services')->assertStatus(503);
        $this->get('/appointments')->assertStatus(503);
    }

    public function test_direct_tenant_urls_cannot_bypass_maintenance_mode(): void
    {
        $this->seedDemoTenant();
        $this->enableMaintenance();

        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');

        $protectedRoutes = [
            '/dashboard',
            '/branches',
            '/staff',
            '/customers',
            '/services',
            '/appointments',
            '/payments',
            '/reports',
            '/settings',
            '/audit',
        ];

        foreach ($protectedRoutes as $route) {
            $this->get($route)->assertStatus(503);
        }
    }

    public function test_tenant_login_succeeds_during_maintenance_but_workspace_is_blocked(): void
    {
        $this->seedDemoTenant();
        $this->enableMaintenance();

        $response = $this->post('/workspace/login', [
            'email' => 'demo@trimly.test',
            'password' => 'TrimlyDemo!2026',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertAuthenticated();

        $this->get('/dashboard')->assertStatus(503);
        $this->get('/branches')->assertStatus(503);
        $this->get('/staff')->assertStatus(503);
    }

    public function test_login_page_is_fully_accessible_during_maintenance(): void
    {
        $this->seedDemoTenant();
        $this->enableMaintenance();

        $this->get('/workspace/login')->assertOk();
        $this->get('/workspace/login')->assertViewIs('auth.login');
    }

    public function test_root_redirects_to_login_during_maintenance(): void
    {
        $this->enableMaintenance();

        $this->get('/')->assertRedirect('/workspace/login');
    }

    public function test_root_still_accesses_trimly_root_during_maintenance_mode(): void
    {
        $this->seedDemoTenant();
        $this->enableMaintenance();

        $this->signInAsRoot();

        $this->get('/trimly-root')->assertOk();
        $this->get('/trimly-root/clients')->assertOk();
        $this->get('/trimly-root/features')->assertOk();
        $this->get('/trimly-root/audit')->assertOk();
    }

    public function test_root_can_login_during_maintenance_mode(): void
    {
        $this->seedDemoTenant();
        $this->enableMaintenance();

        $root = User::firstOrCreate(
            ['email' => 'login-root@trimly.test'],
            [
                'name' => 'Login Root',
                'password' => bcrypt('Root!2026'),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]
        );

        $response = $this->post('/workspace/login', [
            'email' => 'login-root@trimly.test',
            'password' => 'Root!2026',
        ]);

        $response->assertRedirect('/trimly-root');
        $this->assertAuthenticatedAs($root);
        $this->get('/trimly-root')->assertOk();
    }

    public function test_disabling_maintenance_mode_immediately_restores_access(): void
    {
        $this->seedDemoTenant();
        $this->enableMaintenance();

        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');

        $this->get('/dashboard')->assertStatus(503);

        $this->disableMaintenance();

        $this->get('/dashboard')->assertOk();
        $this->get('/branches')->assertOk();
        $this->get('/staff')->assertOk();
    }

    public function test_maintenance_mode_does_not_alter_tenant_statuses_or_other_tenant_data(): void
    {
        $tenant = $this->seedDemoTenant();
        $demo2 = $this->seedDemoTenant('trimly-demo2', 'Trimly Demo 2 Tenant');

        $originalStatuses = [
            $tenant->id => ['status' => $tenant->status, 'is_active' => (bool) $tenant->is_active],
            $demo2->id => ['status' => $demo2->status, 'is_active' => (bool) $demo2->is_active],
        ];

        $originalUserActive = User::where('email', 'demo@trimly.test')->value('is_active');
        $originalUserActiveDemo2 = User::where('email', 'trimly-demo2@trimly.test')->value('is_active');

        $this->enableMaintenance();

        $tenant->refresh();
        $demo2->refresh();

        $this->assertSame($originalStatuses[$tenant->id]['status'], $tenant->status);
        $this->assertSame($originalStatuses[$tenant->id]['is_active'], (bool) $tenant->is_active);
        $this->assertSame($originalStatuses[$demo2->id]['status'], $demo2->status);
        $this->assertSame($originalStatuses[$demo2->id]['is_active'], (bool) $demo2->is_active);

        $this->assertSame($originalUserActive, User::where('email', 'demo@trimly.test')->value('is_active'));
        $this->assertSame($originalUserActiveDemo2, User::where('email', 'trimly-demo2@trimly.test')->value('is_active'));

        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');
        $this->get('/dashboard')->assertStatus(503);

        $tenant->refresh();
        $demo2->refresh();

        $this->assertSame($originalStatuses[$tenant->id]['status'], $tenant->status);
        $this->assertSame($originalStatuses[$tenant->id]['is_active'], (bool) $tenant->is_active);
        $this->assertSame($originalStatuses[$demo2->id]['status'], $demo2->status);
        $this->assertSame($originalStatuses[$demo2->id]['is_active'], (bool) $demo2->is_active);

        $this->disableMaintenance();

        $tenant->refresh();
        $demo2->refresh();

        $this->assertSame($originalStatuses[$tenant->id]['status'], $tenant->status);
        $this->assertSame($originalStatuses[$tenant->id]['is_active'], (bool) $tenant->is_active);
        $this->assertSame($originalStatuses[$demo2->id]['status'], $demo2->status);
        $this->assertSame($originalStatuses[$demo2->id]['is_active'], (bool) $demo2->is_active);
    }

    public function test_future_tenants_are_automatically_covered_without_special_code(): void
    {
        $this->enableMaintenance();

        $newTenant = Tenant::create([
            'slug' => 'future-tenant',
            'name' => 'Future Tenant',
            'domain' => null,
            'settings' => ['brand_name' => 'Future'],
            'is_active' => true,
            'status' => 'active',
        ]);

        $branch = Branch::create([
            'tenant_id' => $newTenant->id,
            'slug' => 'main',
            'name' => 'Main',
            'address' => 'Test',
            'phone' => '+1',
            'settings' => ['currency' => 'USD'],
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Future Manager',
            'email' => 'future@trimly.test',
            'password' => bcrypt('Password!2026'),
            'tenant_id' => $newTenant->id,
            'branch_id' => $branch->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        foreach (['branches', 'customers', 'services', 'staff', 'appointments', 'online_booking', 'payments', 'reports', 'website', 'notifications'] as $feature) {
            TenantFeature::firstOrCreate(
                ['tenant_id' => $newTenant->id, 'feature' => $feature],
                ['enabled' => true]
            );
        }

        $this->actingAs($user);
        $this->get('/dashboard')->assertStatus(503);
        $this->get('/branches')->assertStatus(503);

        $this->disableMaintenance();

        $this->get('/dashboard')->assertOk();
    }

    public function test_tenant_status_remains_independent_from_maintenance_mode(): void
    {
        $tenant = $this->seedDemoTenant();

        $tenant->update(['status' => 'suspended', 'is_active' => false]);

        $this->disableMaintenance();

        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');

        $this->get('/dashboard')->assertStatus(403);

        $this->enableMaintenance();

        $tenant->refresh();
        $this->assertSame('suspended', $tenant->status);
        $this->assertFalse((bool) $tenant->is_active);

        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');

        $this->get('/dashboard')->assertStatus(503);

        $tenant->refresh();
        $this->assertSame('suspended', $tenant->status);
        $this->assertFalse((bool) $tenant->is_active);
    }

    public function test_maintenance_response_is_returned_not_normal_workspace(): void
    {
        $this->seedDemoTenant();
        $this->enableMaintenance();
        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');

        $response = $this->get('/dashboard');
        $response->assertStatus(503);
        $response->assertSee('Under Maintenance');
        $response->assertSee('Tenant workspaces are temporarily unavailable');
        $response->assertSee('Return to Login');
    }

    public function test_tenant_user_sees_return_to_login_and_can_reach_login_during_maintenance(): void
    {
        // 1. Log into Demo.
        $this->seedDemoTenant();
        $user = $this->signInAsTenant('trimly-demo', 'demo@trimly.test');

        // 2. Enable maintenance.
        $this->enableMaintenance();

        // 3. Visit /dashboard.
        // 4. Confirm the Under Maintenance page appears.
        $response = $this->get('/dashboard');
        $response->assertStatus(503);
        $response->assertSee('Under Maintenance');

        // 5. Confirm "Return to Login" is visible.
        $response->assertSee('Return to Login');
        $response->assertSee(route('workspace.login'));

        // 6. Click it and confirm it reaches /workspace/login.
        $loginResponse = $this->get('/workspace/login');
        $loginResponse->assertOk();
        $loginResponse->assertSee('Welcome back');
        $loginResponse->assertSee('Sign in to your Trimly workspace.');

        // Confirm user is not logged out automatically.
        $this->assertAuthenticatedAs($user);
    }

    public function test_root_maintenance_behavior_is_unchanged(): void
    {
        $this->seedDemoTenant();
        $this->enableMaintenance();
        $admin = $this->signInAsRoot();

        // Root can still access platform dashboard during maintenance
        $this->get('/trimly-root')->assertOk();

        // Root visiting /workspace/login is still redirected to platform dashboard
        $response = $this->get('/workspace/login');
        $response->assertRedirect('/trimly-root');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_maintenance_off_allows_public_domain_and_auth_access(): void
    {
        $this->disableMaintenance();

        // 1. Root route redirects to workspace login
        $this->get('/')->assertRedirect('/workspace/login');

        // 2. Login page is 200 OK
        $this->get('/workspace/login')->assertOk();

        // 3. Register page is 200 OK
        $this->get('/workspace/register')->assertOk();
    }

    public function test_maintenance_off_allows_valid_tenant_workspace_access(): void
    {
        $this->disableMaintenance();
        $this->seedDemoTenant();
        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');

        $this->get('/dashboard')->assertOk();
        $this->get('/branches')->assertOk();
        $this->get('/services')->assertOk();
        $this->get('/appointments')->assertOk();
        $this->get('/staff')->assertOk();
        $this->get('/customers')->assertOk();
        $this->get('/payments')->assertOk();
        $this->get('/reports')->assertOk();
    }

    public function test_maintenance_on_blocks_only_intended_scopes_and_preserves_root_and_login(): void
    {
        $tenant = $this->seedDemoTenant();
        $this->enableMaintenance();

        // Guest accessing /workspace/login is allowed
        $this->get('/workspace/login')->assertOk();

        // Guest accessing public booking is blocked when maintenance is on
        $this->get('/booking/' . $tenant->slug)->assertStatus(503);

        // Tenant user is blocked from workspace routes with 503
        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');
        $this->get('/dashboard')->assertStatus(503);
        $this->get('/branches')->assertStatus(503);

        // Root user can still access root console
        $root = $this->signInAsRoot();
        $this->get('/trimly-root')->assertOk();
        $this->get('/trimly-root/maintenance')->assertOk();
    }

    public function test_expired_maintenance_automatically_behaves_as_off(): void
    {
        $this->seedDemoTenant();
        $root = $this->signInAsRoot();

        $now = Carbon::now();
        $pastEndTime = $now->copy()->subMinutes(5);

        // Set maintenance active with past scheduled end and auto_end enabled
        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => true]);
        RootSetting::query()->updateOrCreate(['key' => 'maintenance_scheduled_end'], ['value' => $pastEndTime->toIso8601String()]);
        RootSetting::query()->updateOrCreate(['key' => 'maintenance_auto_end'], ['value' => '1']);

        $service = app(MaintenanceModeService::class);

        // isActive automatically evaluates auto-end and auto-disables
        $this->assertFalse($service->isActive());
        $this->assertFalse((bool) root_setting('general_maintenance_mode'));

        // Workspaces are immediately accessible
        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');
        $this->get('/dashboard')->assertOk();
    }

    public function test_expired_scheduled_window_in_the_past_cannot_activate_maintenance(): void
    {
        $this->seedDemoTenant();
        $this->disableMaintenance();

        $now = Carbon::now();
        $pastStart = $now->copy()->subHours(2);
        $pastEnd = $now->copy()->subHour();

        RootSetting::query()->updateOrCreate(['key' => 'maintenance_scheduled_start'], ['value' => $pastStart->toIso8601String()]);
        RootSetting::query()->updateOrCreate(['key' => 'maintenance_scheduled_end'], ['value' => $pastEnd->toIso8601String()]);
        RootSetting::query()->updateOrCreate(['key' => 'maintenance_auto_end'], ['value' => '1']);

        $service = app(MaintenanceModeService::class);
        $result = $service->checkAndProcessSchedule($now);

        // Must cancel the expired schedule and not activate
        $this->assertSame('expired_cancelled', $result['action']);
        $this->assertFalse($service->isActive());
        $this->assertNull(root_setting('maintenance_scheduled_start'));
        $this->assertNull(root_setting('maintenance_scheduled_end'));

        // Tenant access remains unaffected
        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');
        $this->get('/dashboard')->assertOk();
    }

    public function test_stale_schedule_and_scope_data_cannot_block_access_after_maintenance_disabled(): void
    {
        $this->seedDemoTenant();

        // Simulate stale records lingering in database while maintenance is off
        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => false]);
        RootSetting::query()->updateOrCreate(['key' => 'maintenance_scope_workspaces'], ['value' => '0']);
        RootSetting::query()->updateOrCreate(['key' => 'maintenance_scheduled_start'], ['value' => Carbon::now()->addHour()->toIso8601String()]);
        RootSetting::query()->updateOrCreate(['key' => 'maintenance_scheduled_end'], ['value' => Carbon::now()->addHours(2)->toIso8601String()]);

        $service = app(MaintenanceModeService::class);

        // Calling disable cleans up all lingering stale keys even if not currently active
        $service->disable(null, 'cleanup_test');

        $this->assertNull(root_setting('maintenance_scheduled_start'));
        $this->assertNull(root_setting('maintenance_scheduled_end'));
        $this->assertNull(root_setting('maintenance_scope_workspaces'));
        $this->assertTrue($service->isWorkspacesAccessible());

        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');
        $this->get('/dashboard')->assertOk();
    }

    public function test_boolean_parsing_edge_cases_never_cause_false_maintenance(): void
    {
        $this->seedDemoTenant();
        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');
        $service = app(MaintenanceModeService::class);

        // String "false"
        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => 'false']);
        $this->assertFalse($service->isActive());
        $this->get('/dashboard')->assertOk();

        // String "0"
        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => '0']);
        $this->assertFalse($service->isActive());
        $this->get('/dashboard')->assertOk();

        // String "off"
        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => 'off']);
        $this->assertFalse($service->isActive());
        $this->get('/dashboard')->assertOk();

        // String "true" activates maintenance
        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => 'true']);
        $this->assertTrue($service->isActive());
        $this->get('/dashboard')->assertStatus(503);

        // String "1" activates maintenance
        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => '1']);
        $this->assertTrue($service->isActive());
        $this->get('/dashboard')->assertStatus(503);

        // Reset to false
        $this->disableMaintenance();
    }

    public function test_domain_and_host_resolution_failures_are_not_reported_as_maintenance(): void
    {
        $this->disableMaintenance();

        // 1. Non-existent tenant booking slug returns 404 (NOT 503)
        $this->get('/booking/completely-invalid-nonexistent-tenant-slug')->assertNotFound();

        // 2. Inactive tenant workspace access returns 403 (NOT 503)
        $this->seedDemoTenant();
        $tenant = Tenant::where('slug', 'trimly-demo')->first();
        $tenant->update(['status' => 'inactive', 'is_active' => false]);

        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');
        $this->get('/dashboard')->assertForbidden();

        // 3. Tenant manager accessing root route returns 403 (NOT 503)
        $tenant->update(['status' => 'active', 'is_active' => true]);
        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');
        $this->get('/trimly-root')->assertForbidden();
    }

    public function test_middleware_order_does_not_cause_false_maintenance_blocking(): void
    {
        $this->disableMaintenance();
        $this->seedDemoTenant();

        // Guest visiting /workspace/login gets 200 OK
        $this->get('/workspace/login')->assertOk();

        // Authenticated tenant user visiting /workspace/login is redirected to /workspace/dashboard (not blocked)
        $this->signInAsTenant('trimly-demo', 'demo@trimly.test');
        $this->get('/workspace/login')->assertRedirect('/workspace/dashboard');

        // When maintenance is ON:
        $this->enableMaintenance();

        // Authenticated tenant visiting /workspace/login is not redirected into a 503 loop, but stays on login
        $this->get('/workspace/login')->assertOk();

        // Authenticated root visiting /workspace/login is redirected to /trimly-root (and trimly-root is 200 OK)
        $this->signInAsRoot();
        $this->get('/workspace/login')->assertRedirect('/trimly-root');
        $this->get('/trimly-root')->assertOk();
    }

    public function test_canonical_maintenance_state_is_used_consistently(): void
    {
        $service = app(MaintenanceModeService::class);

        $this->disableMaintenance();
        $this->assertFalse($service->isActive());
        $this->assertTrue($service->isWorkspacesAccessible());
        $this->assertTrue($service->isPublicBookingAccessible());

        $this->enableMaintenance();
        $this->assertTrue($service->isActive());
        $this->assertFalse($service->isWorkspacesAccessible());
        $this->assertFalse($service->isPublicBookingAccessible());

        $this->disableMaintenance();
        $this->assertFalse($service->isActive());
        $this->assertTrue($service->isWorkspacesAccessible());
        $this->assertTrue($service->isPublicBookingAccessible());
    }
}