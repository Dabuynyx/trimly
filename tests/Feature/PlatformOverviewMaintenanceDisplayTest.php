<?php

namespace Tests\Feature;

use App\Models\RootSetting;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformOverviewMaintenanceDisplayTest extends TestCase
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

    protected function signInAsRoot(): User
    {
        $root = User::query()->updateOrCreate(
            ['email' => 'overview-root@trimly.test'],
            [
                'name' => 'Overview Root',
                'password' => bcrypt('Root!2026'),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]
        );

        $this->actingAs($root);

        return $root;
    }

    public function test_overview_shows_operational_state_when_maintenance_off(): void
    {
        $this->seed(DatabaseSeeder::class);
        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => false]);

        $this->signInAsRoot();

        $response = $this->get('/trimly-root');
        $response->assertOk();
        $response->assertSee('Operational');
        $response->assertSee('All client workspaces are running normally');
        $response->assertSee('All time');
        $response->assertSee('Operating normally');
        $response->assertSee('Not active');
        $response->assertSee('<span class="stat-icon green" data-total-clients-icon>', false);
        $response->assertSee('<span class="stat-icon green" data-active-clients-icon>', false);
        $response->assertSee('<span class="stat-icon orange" data-inactive-clients-icon>', false);
        $response->assertSee('data-total-clients-foot');
        $response->assertDontSee('Maintenance On');
    }

    public function test_overview_shows_maintenance_active_when_enabled(): void
    {
        $this->seed(DatabaseSeeder::class);
        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => true]);

        $this->signInAsRoot();

        $response = $this->get('/trimly-root');
        $response->assertOk();
        $response->assertSee('Platform Status');
        $response->assertSee('Maintenance On');
        $response->assertSee('Tenant workspaces and public booking blocked');
        $response->assertSee('Workspace access suspended');
        $response->assertSee('None active');
        $response->assertSee('<span class="stat-icon red" data-total-clients-icon>', false);
        $response->assertSee('<span class="stat-icon red" data-active-clients-icon>', false);
        $response->assertSee('<span class="stat-icon red" data-inactive-clients-icon>', false);
        $response->assertSee('<div class="stat-value" data-kpi="active_clients">0</div>', false);
        $response->assertSee('data-total-clients-foot');
        $response->assertSee('data-inactive-clients-foot');
        $response->assertSee('stat-icon red');
        $response->assertSee('color:#dc2626');
        $response->assertDontSee('Operational');
    }

    public function test_overview_reflects_state_change_on_refresh(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAsRoot();

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => false]);
        $this->get('/trimly-root')->assertSee('Operational');

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => true]);
        $this->get('/trimly-root')->assertSee('Maintenance On');

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => false]);
        $this->get('/trimly-root')->assertSee('Operational');
    }

    public function test_maintenance_mode_does_not_change_client_statistics_on_overview(): void
    {
        $this->seed(DatabaseSeeder::class);

        $totalBefore = Tenant::count();
        $activeBefore = Tenant::where('status', 'active')->count();
        $inactiveBefore = Tenant::where('status', 'inactive')->count();

        $this->signInAsRoot();

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => false]);
        $offResponse = $this->get('/trimly-root');
        $offResponse->assertSee((string) $totalBefore);

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => true]);
        $onResponse = $this->get('/trimly-root');
        $onResponse->assertSee((string) $totalBefore);
        $onResponse->assertSee((string) $activeBefore);
        $onResponse->assertSee((string) $inactiveBefore);

        $this->assertSame($totalBefore, Tenant::count());
        $this->assertSame($activeBefore, Tenant::where('status', 'active')->count());
        $this->assertSame($inactiveBefore, Tenant::where('status', 'inactive')->count());
    }

    public function test_client_badges_show_inactive_when_maintenance_is_on_in_overview(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAsRoot();

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => false]);
        $this->get('/trimly-root')->assertSee('Active');

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => true]);
        $this->get('/trimly-root')->assertSee('Inactive (Maintenance)');

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => false]);
        $this->get('/trimly-root')->assertSee('Active');
    }

    public function test_client_badges_show_inactive_when_maintenance_is_on_in_clients_index(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAsRoot();

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => false]);
        $this->get('/trimly-root/clients')->assertSee('Active');

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => true]);
        $this->get('/trimly-root/clients')->assertSee('Inactive (Maintenance)');
    }

    public function test_client_badge_shows_inactive_when_maintenance_is_on_in_client_show(): void
    {
        $this->seed(DatabaseSeeder::class);
        $tenant = Tenant::where('slug', 'trimly-demo')->firstOrFail();
        $this->signInAsRoot();

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => false]);
        $this->get("/trimly-root/clients/{$tenant->id}")->assertSee('Active');

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => true]);
        $this->get("/trimly-root/clients/{$tenant->id}")->assertSee('Inactive (Maintenance)');
    }

    public function test_overview_shows_maintenance_mode_off_and_enable_button_when_off(): void
    {
        $this->seed(DatabaseSeeder::class);
        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => false]);

        $this->signInAsRoot();

        $response = $this->get('/trimly-root');
        $response->assertOk();
        $response->assertSee('Maintenance Mode Off');
        $response->assertSee('Enable Maintenance');
        $response->assertDontSee('Disable Maintenance');
    }

    public function test_overview_shows_maintenance_mode_on_and_disable_button_when_on(): void
    {
        $this->seed(DatabaseSeeder::class);
        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => true]);

        $this->signInAsRoot();

        $response = $this->get('/trimly-root');
        $response->assertOk();
        $response->assertSee('Maintenance Mode On');
        $response->assertSee('Disable Maintenance');
        $response->assertDontSee('Enable Maintenance');
    }

    public function test_overview_quick_action_enables_maintenance_immediately_via_standard_form(): void
    {
        $this->seed(DatabaseSeeder::class);
        $root = $this->signInAsRoot();

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => false]);

        $response = $this->post('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'immediate',
            'reason' => 'Emergency Maintenance',
            'redirect_to' => 'overview',
        ]);

        $response->assertRedirect('/trimly-root');
        $this->assertTrue((bool) root_setting('general_maintenance_mode', false));

        $log = \App\Models\AuditLog::query()->where('event', 'maintenance_enabled')->latest()->first();
        $this->assertNotNull($log);
        $this->assertSame($root->id, $log->user_id);
    }

    public function test_overview_quick_action_disables_maintenance_immediately_via_standard_form(): void
    {
        $this->seed(DatabaseSeeder::class);
        $root = $this->signInAsRoot();

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => true]);

        $response = $this->post('/trimly-root/maintenance/disable', [
            'redirect_to' => 'overview',
        ]);

        $response->assertRedirect('/trimly-root');
        $this->assertFalse((bool) root_setting('general_maintenance_mode', false));

        $log = \App\Models\AuditLog::query()->where('event', 'maintenance_disabled')->latest()->first();
        $this->assertNotNull($log);
        $this->assertSame($root->id, $log->user_id);
    }

    public function test_overview_quick_action_enables_and_disables_via_json_ajax(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAsRoot();

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => false]);

        $enableRes = $this->postJson('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'immediate',
            'reason' => 'Emergency Maintenance',
        ]);

        $enableRes->assertOk();
        $enableRes->assertJson([
            'success' => true,
            'state' => 'active',
        ]);
        $this->assertTrue((bool) root_setting('general_maintenance_mode', false));

        $disableRes = $this->postJson('/trimly-root/maintenance/disable');

        $disableRes->assertOk();
        $disableRes->assertJson([
            'success' => true,
            'state' => 'operational',
        ]);
        $this->assertFalse((bool) root_setting('general_maintenance_mode', false));
    }

    public function test_live_status_reflects_maintenance_state_for_live_sync(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAsRoot();

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => false]);
        $resOff = $this->getJson('/trimly-root/live-status');
        $resOff->assertOk();
        $resOff->assertJson(['maintenance_mode' => false]);
        $this->assertArrayHasKey('overview_status', $resOff->json());
        $this->assertSame('Operational', $resOff->json('overview_status.status_label'));
        $this->assertSame('All time', $resOff->json('overview_status.total_clients_foot'));
        $this->assertSame('Operating normally', $resOff->json('overview_status.active_clients_foot'));
        $this->assertSame('Not active', $resOff->json('overview_status.inactive_clients_foot'));
        $this->assertSame(1, $resOff->json('kpis.active_clients'));
        $this->assertSame(0, $resOff->json('kpis.inactive_clients'));

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => true]);
        $resOn = $this->getJson('/trimly-root/live-status');
        $resOn->assertOk();
        $resOn->assertJson(['maintenance_mode' => true]);
        $this->assertSame('Maintenance On', $resOn->json('overview_status.status_label'));
        $this->assertSame('Tenant workspaces and public booking blocked', $resOn->json('overview_status.description'));
        $this->assertSame('Workspace access suspended', $resOn->json('overview_status.total_clients_foot'));
        $this->assertSame('None active', $resOn->json('overview_status.active_clients_foot'));
        $this->assertSame('Workspace access suspended', $resOn->json('overview_status.inactive_clients_foot'));
        $this->assertSame(0, $resOn->json('kpis.active_clients'));
        $this->assertSame(1, $resOn->json('kpis.inactive_clients'));
    }

    public function test_overview_displays_both_areas_blocked_when_workspaces_and_booking_affected(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAsRoot();

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => true]);
        RootSetting::query()->updateOrCreate(['key' => 'maintenance_scope_workspaces'], ['value' => false]);
        RootSetting::query()->updateOrCreate(['key' => 'maintenance_scope_public_booking'], ['value' => false]);

        $response = $this->get('/trimly-root');
        $response->assertOk();
        $response->assertSee('Platform Status');
        $response->assertSee('Maintenance On');
        $response->assertSee('Tenant workspaces and public booking blocked');
        $response->assertSee('Workspace access suspended');
        $response->assertSee('Inactive (Maintenance)');
    }

    public function test_overview_displays_only_booking_disabled_when_workspaces_remain_online(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAsRoot();

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => true]);
        RootSetting::query()->updateOrCreate(['key' => 'maintenance_scope_workspaces'], ['value' => true]);
        RootSetting::query()->updateOrCreate(['key' => 'maintenance_scope_public_booking'], ['value' => false]);

        $response = $this->get('/trimly-root');
        $response->assertOk();
        $response->assertSee('Platform Status');
        $response->assertSee('Maintenance On');
        $response->assertSee('Public booking disabled · Tenant workspaces operational');
        $response->assertDontSee('All client workspaces temporarily blocked');
        $response->assertDontSee('Tenant workspaces blocked');

        // Active clients should still say operating normally because workspaces are online
        $response->assertSee('Operating normally');
        $response->assertDontSee('Workspace access suspended');

        // Client badges should remain Active, NOT Inactive (Maintenance)
        $response->assertSee('Active');
        $response->assertDontSee('Inactive (Maintenance)');
    }

    public function test_overview_displays_only_booking_disabled_when_maintenance_is_off_with_scope_override(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAsRoot();

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => false]);
        RootSetting::query()->updateOrCreate(['key' => 'maintenance_scope_public_booking'], ['value' => false]);

        $response = $this->get('/trimly-root');
        $response->assertOk();
        $response->assertSee('Operational');
        $response->assertSee('Public booking disabled · Tenant workspaces operational');
        $response->assertSee('Operating normally');
        $response->assertSee('Active');
        $response->assertDontSee('Inactive (Maintenance)');
    }

    public function test_dashboard_live_endpoint_returns_overview_status(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAsRoot();

        RootSetting::query()->updateOrCreate(['key' => 'general_maintenance_mode'], ['value' => true]);

        $response = $this->getJson('/trimly-root/dashboard/live');
        $response->assertOk();
        $response->assertJsonStructure([
            'overview_status' => [
                'is_active',
                'status_label',
                'description',
                'workspaces_accessible',
                'public_booking_accessible',
                'affected_areas',
                'operational_areas',
                'active_clients_foot',
                'inactive_clients_foot',
            ],
        ]);
        $this->assertSame('Maintenance On', $response->json('overview_status.status_label'));
        $this->assertSame('Tenant workspaces and public booking blocked', $response->json('overview_status.description'));
        $this->assertFalse($response->json('overview_status.workspaces_accessible'));
        $this->assertFalse($response->json('overview_status.public_booking_accessible'));
    }
}