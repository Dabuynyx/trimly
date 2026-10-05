<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MaintenanceModeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformSystemSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function signInAsRoot(): User
    {
        $root = User::query()->updateOrCreate(
            ['email' => 'root@trimly.test'],
            [
                'name' => 'Trimly Root',
                'password' => Hash::make('RootPassword123!'),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]
        );

        $this->actingAs($root);

        return $root;
    }

    protected function createTenantManager(): User
    {
        $tenant = Tenant::create([
            'name' => 'Test Barbershop',
            'slug' => 'test-barbershop',
            'status' => 'active',
        ]);

        return User::factory()->create([
            'name' => 'Shop Manager',
            'email' => 'manager@trimly.test',
            'password' => Hash::make('ManagerPass123!'),
            'role' => 'manager',
            'is_active' => true,
            'tenant_id' => $tenant->id,
        ]);
    }

    // 1. Access Control
    public function test_guest_cannot_access_system_settings(): void
    {
        $response = $this->get('/trimly-root/settings');
        $response->assertRedirect('/workspace/login');
    }

    public function test_non_root_user_cannot_access_system_settings(): void
    {
        $manager = $this->createTenantManager();
        $this->actingAs($manager);

        $response = $this->get('/trimly-root/settings');
        $response->assertForbidden();
    }

    // 2. Separation of Responsibilities & View Content
    public function test_system_settings_view_reflects_clean_separation_of_responsibilities(): void
    {
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/settings');
        $response->assertOk();
        $response->assertViewIs('platform.settings.index');

        // Verify page identity and naming
        $response->assertSee('System Settings');
        $response->assertDontSee('Root System Settings');

        // Verify security/password section is completely removed
        $response->assertDontSee('Current Password');
        $response->assertDontSee('New Password');
        $response->assertDontSee('Confirm New Password');
        $response->assertDontSee('Update Password');
        $response->assertDontSee('Update your root admin password.');

        // Verify system appearance settings
        $response->assertSee('System Appearance');
        $response->assertSee('Primary Brand Color');
        $response->assertSee('Secondary Brand Color');

        // Verify platform registration setting
        $response->assertSee('Platform Registration');
        $response->assertSee('Public Registration');

        // Verify misleading Audit Logging toggle is removed
        $response->assertDontSee('Track and record platform-wide administrative actions.');

        // Verify informational Maintenance card with link to dedicated module
        $response->assertSee('Maintenance Status');
        $response->assertSee('Manage in Maintenance Control Center');
        $response->assertSee(route('platform.maintenance.index'));

        // Verify informational Audit card with link to dedicated module
        $response->assertSeeText('Audit & Governance');
        $response->assertSee('Open Platform Audit Dashboard');
        $response->assertSee(route('platform.audit.index'));
    }

    // 3. Password Management belongs strictly to Account & Security
    public function test_password_management_endpoints_removed_from_system_settings(): void
    {
        $this->signInAsRoot();

        $this->post('/trimly-root/settings/password', [
            'current_password' => 'RootPassword123!',
            'password' => 'NewRootPassword2026!',
            'password_confirmation' => 'NewRootPassword2026!',
        ])->assertNotFound();
    }

    public function test_account_and_security_remains_authoritative_for_root_password(): void
    {
        $user = $this->signInAsRoot();

        $response = $this->put('/trimly-root/account/password', [
            'current_password' => 'RootPassword123!',
            'password' => 'NewRootPassword2026!',
            'password_confirmation' => 'NewRootPassword2026!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('NewRootPassword2026!', $user->password));
    }

    // 4. System Appearance Settings Persistence
    public function test_appearance_settings_can_be_updated(): void
    {
        $this->signInAsRoot();

        $response = $this->post('/trimly-root/settings/appearance', [
            'primary_color' => '#1a2b3c',
            'secondary_color' => '#4d5e6f',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertSame('#1a2b3c', root_setting('appearance_primary_color'));
        $this->assertSame('#4d5e6f', root_setting('appearance_secondary_color'));

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'root_appearance_updated',
            'category' => 'platform_administration',
        ]);
    }

    // 5. General Platform Settings Persistence
    public function test_platform_registration_setting_can_be_updated(): void
    {
        $this->signInAsRoot();

        // Disable registration
        $response = $this->post('/trimly-root/settings/general', [
            'allow_registration' => '0',
        ]);
        $response->assertRedirect();
        $this->assertFalse((bool) root_setting('general_allow_registration'));

        // Enable registration
        $response = $this->post('/trimly-root/settings/general', [
            'allow_registration' => '1',
        ]);
        $response->assertRedirect();
        $this->assertTrue((bool) root_setting('general_allow_registration'));

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'root_settings_updated',
            'category' => 'platform_administration',
        ]);
    }

    // 6. Maintenance remains canonical in Maintenance module and not mutable from System Settings
    public function test_system_settings_does_not_mutate_maintenance_mode(): void
    {
        $this->signInAsRoot();

        set_root_setting('general_maintenance_mode', false);

        // Attempting to pass maintenance_mode in settings update should not alter maintenance mode
        $response = $this->post('/trimly-root/settings/general', [
            'maintenance_mode' => '1',
            'allow_registration' => '1',
        ]);
        $response->assertRedirect();

        $this->assertFalse((bool) root_setting('general_maintenance_mode'));
    }

    public function test_maintenance_informational_card_reflects_canonical_service_state(): void
    {
        $root = $this->signInAsRoot();

        // 1. Initially operational
        set_root_setting('general_maintenance_mode', false);
        $response = $this->get('/trimly-root/settings');
        $response->assertOk();
        $response->assertSee('Operational (OFF)');

        // 2. Enabled canonically via MaintenanceModeService
        app(MaintenanceModeService::class)->enable(
            reason: 'Database maintenance',
            description: 'Canonical maintenance test',
            user: $root,
            source: 'maintenance_module'
        );

        $response = $this->get('/trimly-root/settings');
        $response->assertOk();
        $response->assertSee('Active Now');
        $response->assertSee('Platform is currently suspended for active maintenance.');
        $response->assertSee('Turn Off Maintenance Mode');
    }

    public function test_maintenance_mode_can_be_turned_on_and_off_from_settings_page(): void
    {
        $this->signInAsRoot();

        set_root_setting('general_maintenance_mode', false);

        // Verify initial page shows turn on maintenance option
        $this->get('/trimly-root/settings')
            ->assertOk()
            ->assertSee('Turn On Maintenance Mode')
            ->assertSee('settings-maintenance-toggle');

        // Turn on maintenance from settings
        $enableResponse = $this->post('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'immediate',
            'reason' => 'Settings Quick Switch',
            'source' => 'settings_quick_switch',
            'redirect_to' => 'settings',
        ]);

        $enableResponse->assertRedirect(route('platform.settings.index'));
        $enableResponse->assertSessionHas('success');
        $this->assertTrue((bool) root_setting('general_maintenance_mode'));

        // Verify page now shows active state and turn off maintenance option
        $this->get('/trimly-root/settings')
            ->assertOk()
            ->assertSee('Active Now')
            ->assertSee('Turn Off Maintenance Mode');

        // Turn off maintenance from settings
        $disableResponse = $this->post('/trimly-root/maintenance/disable', [
            'source' => 'settings_quick_switch',
            'redirect_to' => 'settings',
        ]);

        $disableResponse->assertRedirect(route('platform.settings.index'));
        $disableResponse->assertSessionHas('success');
        $this->assertFalse((bool) root_setting('general_maintenance_mode'));

        // Verify page reflects operational state again
        $this->get('/trimly-root/settings')
            ->assertOk()
            ->assertSee('Operational (OFF)')
            ->assertSee('Turn On Maintenance Mode');
    }
}
