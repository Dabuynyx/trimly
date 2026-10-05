<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\RootSetting;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use App\Services\FeatureCatalog;
use App\Services\TenantProvisioningService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function signInAsRoot(): User
    {
        $root = User::query()->updateOrCreate(
            ['email' => 'root@trimly.test'],
            [
                'name' => 'Trimly Root',
                'password' => Hash::make('password123'),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]
        );

        $this->actingAs($root);

        return $root;
    }

    protected function createTenantWithManager(string $suffix = 'A'): array
    {
        $tenant = Tenant::create([
            'name' => "Barbershop {$suffix}",
            'slug' => "barbershop-{$suffix}",
            'status' => 'active',
        ]);

        $branch = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => "Main Branch {$suffix}",
            'slug' => "main-branch-{$suffix}",
            'is_active' => true,
        ]);

        $manager = User::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => "Manager {$suffix}",
            'email' => "manager{$suffix}@barbershop.test",
            'password' => Hash::make('password123'),
            'role' => 'manager',
            'is_active' => true,
        ]);

        return [$tenant, $manager, $branch];
    }

    protected function createStaff(Tenant $tenant, Branch $branch, string $suffix = 'A'): User
    {
        return User::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => "Staff {$suffix}",
            'email' => "staff{$suffix}@barbershop.test",
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'is_active' => true,
        ]);
    }

    public function test_root_can_access_features_dashboard(): void
    {
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/features');

        $response->assertOk();
        $response->assertViewIs('platform.features.index');
        $response->assertSee('Feature Management');
        $response->assertSee('Platform Features Catalog');

        foreach (FeatureCatalog::keys() as $key) {
            $response->assertSee($key);
        }
    }

    public function test_tenant_manager_cannot_access_features(): void
    {
        [$tenant, $manager] = $this->createTenantWithManager();
        $this->actingAs($manager);

        $this->get('/trimly-root/features')->assertStatus(403);
        $this->get('/trimly-root/features/appointments')->assertStatus(403);
        $this->post('/trimly-root/features/appointments/toggle-default')->assertStatus(403);
        $this->post("/trimly-root/features/appointments/tenants/{$tenant->id}/toggle")->assertStatus(403);
    }

    public function test_tenant_staff_cannot_access_features(): void
    {
        [$tenant, $manager, $branch] = $this->createTenantWithManager();
        $staff = $this->createStaff($tenant, $branch);
        $this->actingAs($staff);

        $this->get('/trimly-root/features')->assertStatus(403);
        $this->get('/trimly-root/features/appointments')->assertStatus(403);
        $this->post('/trimly-root/features/appointments/toggle-default')->assertStatus(403);
        $this->post("/trimly-root/features/appointments/tenants/{$tenant->id}/toggle")->assertStatus(403);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/trimly-root/features')->assertRedirect('/workspace/login');
        $this->get('/trimly-root/features/appointments')->assertRedirect('/workspace/login');
        $this->post('/trimly-root/features/appointments/toggle-default')->assertRedirect('/workspace/login');
    }

    public function test_features_load_from_real_database_and_configuration(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/features');

        $response->assertOk();
        $response->assertSee('Online Booking');
        $response->assertSee('Appointments');
        $response->assertSee('Customers');
        $response->assertSee('Services');
        $response->assertSee('Staff');
        $response->assertSee('Branches');
        $response->assertSee('Payments');
        $response->assertSee('Reports');
        $response->assertSee('Website');
        $response->assertSee('Notifications');
    }

    public function test_platform_feature_default_enable_disable_persists(): void
    {
        $this->signInAsRoot();

        // 1. Initial toggle
        $response = $this->post('/trimly-root/features/online_booking/toggle-default');
        $response->assertRedirect();

        $currentState = FeatureCatalog::isDefaultEnabled('online_booking');

        $this->assertDatabaseHas('root_settings', [
            'key' => 'feature_default_online_booking',
            'value' => $currentState ? '1' : '0',
        ]);

        // 2. Toggle again to verify reversal
        $this->post('/trimly-root/features/online_booking/toggle-default');

        $this->assertDatabaseHas('root_settings', [
            'key' => 'feature_default_online_booking',
            'value' => $currentState ? '0' : '1',
        ]);
        $this->assertSame(! $currentState, FeatureCatalog::isDefaultEnabled('online_booking'));
    }

    public function test_tenant_feature_state_persists(): void
    {
        $this->signInAsRoot();
        [$tenant] = $this->createTenantWithManager();

        $featureRecord = TenantFeature::where('tenant_id', $tenant->id)
            ->where('feature', 'appointments')
            ->first();

        $initialEnabled = $featureRecord ? $featureRecord->enabled : true;

        $response = $this->post("/trimly-root/features/appointments/tenants/{$tenant->id}/toggle");
        $response->assertRedirect();

        $this->assertDatabaseHas('tenant_features', [
            'tenant_id' => $tenant->id,
            'feature' => 'appointments',
            'enabled' => ! $initialEnabled,
        ]);

        // Toggle again
        $this->post("/trimly-root/features/appointments/tenants/{$tenant->id}/toggle");

        $this->assertDatabaseHas('tenant_features', [
            'tenant_id' => $tenant->id,
            'feature' => 'appointments',
            'enabled' => $initialEnabled,
        ]);
    }

    public function test_new_tenants_receive_the_correct_default_feature_configuration(): void
    {
        $this->signInAsRoot();

        // Configure platform defaults
        FeatureCatalog::setDefault('appointments', false);
        FeatureCatalog::setDefault('reports', true);

        // Create tenant directly
        $tenant1 = Tenant::create([
            'name' => 'Auto Default Barbershop',
            'slug' => 'auto-default-barbershop',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('tenant_features', [
            'tenant_id' => $tenant1->id,
            'feature' => 'appointments',
            'enabled' => false,
        ]);

        $this->assertDatabaseHas('tenant_features', [
            'tenant_id' => $tenant1->id,
            'feature' => 'reports',
            'enabled' => true,
        ]);

        // Provision tenant via service without explicit features
        $provisioner = app(TenantProvisioningService::class);
        $tenant2 = $provisioner->provision([
            'name' => 'Provisioned Default Shop',
            'slug' => 'provisioned-default-shop',
            'manager_name' => 'Bob Manager',
            'manager_email' => 'bob@provisioned.test',
            'manager_password' => 'password123',
            'branch_name' => 'Main',
        ]);

        $this->assertDatabaseHas('tenant_features', [
            'tenant_id' => $tenant2->id,
            'feature' => 'appointments',
            'enabled' => false,
        ]);

        $this->assertDatabaseHas('tenant_features', [
            'tenant_id' => $tenant2->id,
            'feature' => 'reports',
            'enabled' => true,
        ]);
    }

    public function test_feature_changes_create_audit_events(): void
    {
        $root = $this->signInAsRoot();
        [$tenant] = $this->createTenantWithManager();

        // 1. Toggle default creates audit
        $this->post('/trimly-root/features/payments/toggle-default');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $root->id,
            'event' => 'root_feature_default_updated',
            'category' => 'platform_administration',
        ]);

        $log = AuditLog::where('event', 'root_feature_default_updated')->latest()->first();
        $this->assertNotNull($log);
        $this->assertSame('payments', $log->metadata['feature']);
        $this->assertArrayNotHasKey('password', $log->metadata);
        $this->assertArrayNotHasKey('token', $log->metadata);

        // 2. Toggle tenant feature creates audit
        $this->post("/trimly-root/features/payments/tenants/{$tenant->id}/toggle");

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $root->id,
            'event' => 'tenant_feature_toggled',
            'category' => 'platform_administration',
        ]);

        $tenantLog = AuditLog::where('event', 'tenant_feature_toggled')->latest()->first();
        $this->assertNotNull($tenantLog);
        $this->assertSame($tenant->id, $tenantLog->metadata['tenant_id']);
        $this->assertSame('payments', $tenantLog->metadata['feature']);
    }

    public function test_feature_details_work(): void
    {
        $this->signInAsRoot();
        [$tenant] = $this->createTenantWithManager();

        $response = $this->get('/trimly-root/features/branches');

        $response->assertOk();
        $response->assertViewIs('platform.features.show');
        $response->assertSee('Branches');
        $response->assertSee('Multi-location management');
        $response->assertSee($tenant->name);
        $response->assertSee('Client Workspaces Breakdown');
        $response->assertSee('Feature Audit History');
    }

    public function test_empty_states_work_when_no_tenants_exist(): void
    {
        $this->signInAsRoot();

        $this->assertSame(0, Tenant::count());

        $indexResponse = $this->get('/trimly-root/features');
        $indexResponse->assertOk();
        $indexResponse->assertSee('No clients yet');

        $showResponse = $this->get('/trimly-root/features/customers');
        $showResponse->assertOk();
        $showResponse->assertSee('No clients registered yet');
    }

    public function test_invalid_feature_returns_404(): void
    {
        $this->signInAsRoot();
        [$tenant] = $this->createTenantWithManager();

        $this->get('/trimly-root/features/invalid_feature_key')->assertNotFound();
        $this->post('/trimly-root/features/invalid_feature_key/toggle-default')->assertNotFound();
        $this->post("/trimly-root/features/invalid_feature_key/tenants/{$tenant->id}/toggle")->assertNotFound();
    }

    public function test_system_settings_functionality_works(): void
    {
        $this->signInAsRoot();

        // 1. Settings index
        $response = $this->get('/trimly-root/settings');
        $response->assertOk();
        $response->assertViewIs('platform.settings.index');
        $response->assertSee('System Settings');
        $response->assertDontSee('Root System Settings');
        $response->assertDontSee('Current Password');
        $response->assertDontSee('New Password');
        $response->assertDontSee('Update Password');
        $response->assertSee('System Appearance');
        $response->assertSee('Platform Registration');
        $response->assertSee('Maintenance Status');
        $response->assertSeeText('Audit & Governance');

        // 2. Update appearance
        $appearanceResponse = $this->post('/trimly-root/settings/appearance', [
            'primary_color' => '#112233',
            'secondary_color' => '#445566',
        ]);
        $appearanceResponse->assertRedirect();
        $this->assertSame('#112233', root_setting('appearance_primary_color'));
        $this->assertSame('#445566', root_setting('appearance_secondary_color'));

        // 3. Update general platform settings
        $settingsResponse = $this->post('/trimly-root/settings/general', [
            'allow_registration' => '0',
        ]);
        $settingsResponse->assertRedirect();
        $this->assertFalse((bool) root_setting('general_allow_registration'));

        // 4. Password management routes are not available in System Settings
        $this->post('/trimly-root/settings/password', [
            'current_password' => 'password123',
            'password' => 'newSecretPass2026',
            'password_confirmation' => 'newSecretPass2026',
        ])->assertNotFound();

        $this->post('/trimly-root/features/password', [
            'current_password' => 'password123',
            'password' => 'newSecretPass2026',
            'password_confirmation' => 'newSecretPass2026',
        ])->assertMethodNotAllowed();
    }

    public function test_legacy_settings_post_routes_remain_functional(): void
    {
        $this->signInAsRoot();

        $this->post('/trimly-root/features/appearance', [
            'primary_color' => '#aabbcc',
            'secondary_color' => '#ddeeff',
        ])->assertRedirect();

        $this->assertSame('#aabbcc', root_setting('appearance_primary_color'));
        $this->assertSame('#ddeeff', root_setting('appearance_secondary_color'));

        $this->post('/trimly-root/features/settings', [
            'allow_registration' => '1',
        ])->assertRedirect();

        $this->assertTrue((bool) root_setting('general_allow_registration'));
    }
}
