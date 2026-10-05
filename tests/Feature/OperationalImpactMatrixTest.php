<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\RootSetting;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationalImpactMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RootSetting::query()->updateOrCreate(
            ['key' => 'general_maintenance_mode'],
            ['value' => false]
        );
        RootSetting::query()->updateOrCreate(
            ['key' => 'maintenance_scope_workspaces'],
            ['value' => null]
        );
        RootSetting::query()->updateOrCreate(
            ['key' => 'maintenance_scope_public_booking'],
            ['value' => null]
        );
    }

    protected function seedDemoTenant(): Tenant
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::where('slug', 'trimly-demo')->first();
        $branch = Branch::where('tenant_id', $tenant->id)->first();

        Service::firstOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'Haircut'],
            [
                'branch_id' => $branch->id,
                'price_cents' => 2500,
                'duration_minutes' => 30,
                'status' => 'active',
                'is_active' => true,
            ]
        );

        foreach (['branches', 'customers', 'services', 'staff', 'appointments', 'online_booking', 'payments', 'reports', 'website', 'notifications'] as $feature) {
            TenantFeature::firstOrCreate(
                ['tenant_id' => $tenant->id, 'feature' => $feature],
                ['enabled' => true]
            );
        }

        return $tenant;
    }

    protected function signInAsRoot(): User
    {
        $root = User::firstOrCreate(
            ['email' => 'root@trimly.test'],
            [
                'name' => 'Root Administrator',
                'password' => bcrypt('Root!2026'),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]
        );

        $this->actingAs($root);

        return $root;
    }

    public function test_operational_impact_matrix_displays_controllable_switches_and_protected_areas(): void
    {
        $this->seedDemoTenant();
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/maintenance');
        $response->assertOk();
        $response->assertSee('Operational Impact Matrix');
        $response->assertSee('Controllable Subsystems');
        $response->assertSee('Tenant Workspaces');
        $response->assertSee('Public Booking');
        $response->assertSee('Protected Infrastructure');
        $response->assertSee('ROOT Console');
        $response->assertSee('Authentication Endpoints');
        $response->assertSee('Runtime Invariants');
        $response->assertSee('Tenant & User Data Invariants', false);
        $response->assertSee('matrix-toggle-workspaces');
        $response->assertSee('matrix-toggle-public_booking');
    }

    public function test_tenant_workspaces_can_be_independently_toggled_off_and_blocks_workspaces(): void
    {
        $tenant = $this->seedDemoTenant();
        $manager = User::where('email', 'demo@trimly.test')->first();

        // Initially accessible
        $this->actingAs($manager);
        $this->get('/dashboard')->assertOk();

        // Root turns off Tenant Workspaces scope
        $root = $this->signInAsRoot();
        $response = $this->postJson('/trimly-root/maintenance/scope', [
            'scope' => 'workspaces',
            'enabled' => false,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'scope' => 'workspaces',
            'enabled' => false,
            'scope_data' => [
                'accessible' => false,
                'status_label' => 'Blocked (503)',
            ],
        ]);

        // Tenant user now receives 503
        $this->actingAs($manager);
        $this->get('/dashboard')->assertStatus(503);
        $this->get('/branches')->assertStatus(503);

        // Public booking remains completely accessible to visitors
        auth()->logout();
        $this->flushSession();
        $this->get('/booking/' . $tenant->slug)->assertOk();

        // Auth remains accessible for guests
        $this->get('/workspace/login')->assertOk();

        // Root console remains accessible
        $this->signInAsRoot();
        $this->get('/trimly-root/maintenance')->assertOk();

        // Root turns Tenant Workspaces scope back ON
        $response = $this->postJson('/trimly-root/maintenance/scope', [
            'scope' => 'workspaces',
            'enabled' => true,
        ]);
        $response->assertOk();

        // Tenant user can access dashboard again
        $this->actingAs($manager);
        $this->get('/dashboard')->assertOk();
    }

    public function test_public_booking_can_be_independently_toggled_off_and_blocks_booking(): void
    {
        $tenant = $this->seedDemoTenant();
        $manager = User::where('email', 'demo@trimly.test')->first();

        // Initially accessible
        $this->get('/booking/' . $tenant->slug)->assertOk();

        // Root turns off Public Booking scope
        $this->signInAsRoot();
        $response = $this->postJson('/trimly-root/maintenance/scope', [
            'scope' => 'public_booking',
            'enabled' => false,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'scope' => 'public_booking',
            'enabled' => false,
            'scope_data' => [
                'accessible' => false,
                'status_label' => 'Blocked (503)',
            ],
        ]);

        // Public customer booking is blocked with 503
        auth()->logout();
        $this->flushSession();
        $this->get('/booking/' . $tenant->slug)->assertStatus(503);
        $this->post('/booking/' . $tenant->slug . '/service', ['service_id' => 1])->assertStatus(503);

        // Tenant workspaces remain operational
        $this->actingAs($manager);
        $this->get('/dashboard')->assertOk();

        // Auth remains accessible for guests
        auth()->logout();
        $this->flushSession();
        $this->get('/workspace/login')->assertOk();

        // Root console remains accessible
        $this->signInAsRoot();
        $this->get('/trimly-root/maintenance')->assertOk();

        // Reopening public booking restores it
        $this->postJson('/trimly-root/maintenance/scope', [
            'scope' => 'public_booking',
            'enabled' => true,
        ])->assertOk();

        auth()->logout();
        $this->flushSession();
        $this->get('/booking/' . $tenant->slug)->assertOk();
    }

    public function test_root_console_and_auth_cannot_be_disabled_via_scope_endpoint(): void
    {
        $this->signInAsRoot();

        // Invalid scope attempts are rejected
        $this->postJson('/trimly-root/maintenance/scope', [
            'scope' => 'root_console',
            'enabled' => false,
        ])->assertStatus(422);

        $this->postJson('/trimly-root/maintenance/scope', [
            'scope' => 'authentication',
            'enabled' => false,
        ])->assertStatus(422);

        $this->postJson('/trimly-root/maintenance/scope', [
            'scope' => 'tenant_data',
            'enabled' => false,
        ])->assertStatus(422);
    }

    public function test_tenant_user_data_invariants_are_preserved_across_scope_changes(): void
    {
        $tenant = $this->seedDemoTenant();
        $manager = User::where('email', 'demo@trimly.test')->first();

        $originalTenantActive = (bool) $tenant->is_active;
        $originalTenantStatus = $tenant->status;
        $originalUserActive = (bool) $manager->is_active;

        $this->signInAsRoot();

        // Toggle both scopes OFF
        $this->postJson('/trimly-root/maintenance/scope', ['scope' => 'workspaces', 'enabled' => false])->assertOk();
        $this->postJson('/trimly-root/maintenance/scope', ['scope' => 'public_booking', 'enabled' => false])->assertOk();

        $tenant->refresh();
        $manager->refresh();

        $this->assertSame($originalTenantActive, (bool) $tenant->is_active);
        $this->assertSame($originalTenantStatus, $tenant->status);
        $this->assertSame($originalUserActive, (bool) $manager->is_active);

        // Toggle both scopes ON
        $this->postJson('/trimly-root/maintenance/scope', ['scope' => 'workspaces', 'enabled' => true])->assertOk();
        $this->postJson('/trimly-root/maintenance/scope', ['scope' => 'public_booking', 'enabled' => true])->assertOk();

        $tenant->refresh();
        $manager->refresh();

        $this->assertSame($originalTenantActive, (bool) $tenant->is_active);
        $this->assertSame($originalTenantStatus, $tenant->status);
        $this->assertSame($originalUserActive, (bool) $manager->is_active);
    }

    public function test_scope_toggles_are_audited(): void
    {
        $this->seedDemoTenant();
        $root = $this->signInAsRoot();

        $this->postJson('/trimly-root/maintenance/scope', [
            'scope' => 'public_booking',
            'enabled' => false,
        ])->assertOk();

        $audit = AuditLog::where('event', 'maintenance_scope_toggled')->latest()->first();

        $this->assertNotNull($audit);
        $this->assertSame($root->id, $audit->user_id);
        $this->assertSame('public_booking', $audit->metadata['scope']);
        $this->assertFalse($audit->metadata['new_state']);
    }

    public function test_live_maintenance_endpoint_returns_real_scope_statuses(): void
    {
        $this->seedDemoTenant();
        $this->signInAsRoot();

        $response = $this->getJson('/trimly-root/maintenance/live');
        $response->assertOk();
        $response->assertJsonStructure([
            'server_time',
            'is_active',
            'scopes' => [
                'workspaces' => ['scope', 'name', 'accessible', 'status_label', 'badge_class'],
                'public_booking' => ['scope', 'name', 'accessible', 'status_label', 'badge_class'],
                'root_console' => ['scope', 'name', 'accessible', 'status_label', 'badge_class'],
                'authentication' => ['scope', 'name', 'accessible', 'status_label', 'badge_class'],
                'tenant_data' => ['scope', 'name', 'accessible', 'status_label', 'badge_class'],
            ],
        ]);
    }

    public function test_non_root_user_cannot_toggle_scopes(): void
    {
        $this->seedDemoTenant();
        $manager = User::where('email', 'demo@trimly.test')->first();

        // Unauthenticated
        $this->postJson('/trimly-root/maintenance/scope', [
            'scope' => 'workspaces',
            'enabled' => false,
        ])->assertStatus(401);

        // Tenant manager
        $this->actingAs($manager);
        $this->post('/trimly-root/maintenance/scope', [
            'scope' => 'workspaces',
            'enabled' => false,
        ])->assertStatus(403);
    }

    public function test_general_maintenance_mode_locks_public_booking_unless_scope_overridden(): void
    {
        $tenant = $this->seedDemoTenant();
        $manager = User::where('email', 'demo@trimly.test')->first();
        $root = $this->signInAsRoot();

        // Enable global maintenance mode
        app(\App\Services\MaintenanceModeService::class)->enable(
            reason: 'Platform Upgrade',
            user: $root
        );

        $this->assertTrue(app(\App\Services\MaintenanceModeService::class)->isActive());

        // Tenant workspaces blocked with 503
        $this->flushSession();
        $this->actingAs($manager);
        $this->get('/dashboard')->assertStatus(503);

        // Public booking is blocked by default during maintenance
        auth()->logout();
        $this->flushSession();
        $this->get('/booking/' . $tenant->slug)->assertStatus(503);

        // Root can independently turn ON public booking override during global maintenance
        $this->signInAsRoot();
        $this->postJson('/trimly-root/maintenance/scope', [
            'scope' => 'public_booking',
            'enabled' => true,
        ])->assertOk();

        // Now public booking is accessible via explicit override
        auth()->logout();
        $this->flushSession();
        $this->get('/booking/' . $tenant->slug)->assertOk();

        // Workspaces remain blocked
        $this->actingAs($manager);
        $this->get('/dashboard')->assertStatus(503);

        // Disabling global maintenance restores all systems and resets scope overrides
        $this->signInAsRoot();
        $this->postJson('/trimly-root/maintenance/disable')->assertOk();

        $this->assertFalse(app(\App\Services\MaintenanceModeService::class)->isActive());
        $this->assertTrue(app(\App\Services\MaintenanceModeService::class)->isWorkspacesAccessible());
        $this->assertTrue(app(\App\Services\MaintenanceModeService::class)->isPublicBookingAccessible());

        // Both workspaces and booking are now accessible again
        auth()->logout();
        $this->flushSession();
        $this->get('/booking/' . $tenant->slug)->assertOk();

        $this->actingAs($manager);
        $this->get('/dashboard')->assertOk();
    }
}
