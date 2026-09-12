<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use App\Models\WebsiteSetting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformTenantManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function signInAsRoot(): User
    {
        $admin = User::factory()->create([
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => null,
        ]);

        $this->actingAs($admin);

        return $admin;
    }

    public function test_root_can_list_clients(): void
    {
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/clients');

        $response->assertOk();
        $response->assertViewIs('platform.clients.index');
    }

    public function test_root_can_view_client(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $this->signInAsRoot();

        $response = $this->get("/trimly-root/clients/{$tenant->id}");

        $response->assertOk();
        $response->assertSee($tenant->name);
        $response->assertSee('Business Information');
        $response->assertSee('Primary Branch');
        $response->assertSee('Manager Account');
        $response->assertSee('Branding');
        $response->assertSee('Enabled Features');
        $response->assertSee('client-header-banner');
        $response->assertSee('color-swatch-badge');
    }


    public function test_root_can_edit_client(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $this->signInAsRoot();

        $response = $this->put("/trimly-root/clients/{$tenant->id}", [
            'name' => 'Updated Business Name',
            'status' => 'active',
            'timezone' => 'America/New_York',
        ]);

        $response->assertRedirect();
        $this->followRedirects($response)->assertSee('Updated Business Name');
        $this->get('/trimly-root/clients')->assertSee('Updated Business Name');
        $this->get("/trimly-root/clients/{$tenant->id}/edit")->assertSee('value="Updated Business Name"', false);

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'name' => 'Updated Business Name',
            'status' => 'active',
            'is_active' => true,
        ]);

        $tenant->refresh();
        $this->assertSame('America/New_York', $tenant->settings['timezone'] ?? null);
    }

    public function test_business_name_update_reaches_tenant_workspace_pages(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $manager = $tenant->users()->where('role', 'manager')->firstOrFail();
        Setting::create([
            'tenant_id' => $tenant->id,
            'key' => 'business_name',
            'value' => 'Old Workspace Name',
        ]);
        $this->signInAsRoot();

        $response = $this->put("/trimly-root/clients/{$tenant->id}", [
            'name' => 'Universal Workspace Name',
            'status' => 'active',
            'timezone' => $tenant->settings['timezone'] ?? 'Asia/Amman',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('settings', [
            'tenant_id' => $tenant->id,
            'key' => 'business_name',
            'value' => 'Universal Workspace Name',
        ]);

        $this->actingAs($manager->fresh());
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Universal Workspace Name');
        $this->get('/settings')
            ->assertOk()
            ->assertSee('value="Universal Workspace Name"', false);
    }

    public function test_legacy_three_field_update_preserves_optional_client_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $manager = $tenant->users()->where('role', 'manager')->firstOrFail();
        $branch = $tenant->branches()->oldest('id')->firstOrFail();
        $originalPassword = $manager->password;
        $originalBranch = $branch->only(['name', 'address', 'phone']);
        $originalBrand = WebsiteSetting::where('tenant_id', $tenant->id)->pluck('value', 'key');
        $originalEnabledFeatures = TenantFeature::where('tenant_id', $tenant->id)->where('enabled', true)->pluck('feature')->all();
        $this->signInAsRoot();

        $response = $this->put("/trimly-root/clients/{$tenant->id}", [
            'name' => 'Legacy Updated Name',
            'status' => 'active',
            'timezone' => 'Europe/London',
        ]);

        $response->assertRedirect();
        $manager->refresh();
        $branch->refresh();
        $this->assertSame($originalPassword, $manager->password);
        $this->assertSame($originalBranch, $branch->only(['name', 'address', 'phone']));
        $this->assertSame($originalBrand->all(), WebsiteSetting::where('tenant_id', $tenant->id)->pluck('value', 'key')->all());
        $this->assertSame($originalEnabledFeatures, TenantFeature::where('tenant_id', $tenant->id)->where('enabled', true)->pluck('feature')->all());
    }

    public function test_root_can_edit_all_client_fields(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $manager = $tenant->users()->where('role', 'manager')->firstOrFail();
        $branch = $tenant->branches()->oldest('id')->firstOrFail();
        $this->signInAsRoot();

        $response = $this->put("/trimly-root/clients/{$tenant->id}", [
            'name' => 'Updated Full Client',
            'slug' => 'updated-full-client',
            'status' => 'suspended',
            'timezone' => 'Asia/Dubai',
            'manager_name' => 'Updated Manager',
            'manager_email' => 'updated-manager@trimly.test',
            'manager_password' => 'new-password-123',
            'manager_password_confirmation' => 'new-password-123',
            'branch_name' => 'Updated Main Branch',
            'branch_address' => '456 Updated Street',
            'branch_phone' => '+962 6 000 0000',
            'brand_name' => 'Updated Brand',
            'primary_color' => '#123456',
            'secondary_color' => '#654321',
            'features_present' => '1',
            'features' => ['branches', 'services', 'website'],
        ]);

        $response->assertRedirect(route('platform.clients.show', $tenant));
        $this->followRedirects($response)
            ->assertSee('Updated Full Client')
            ->assertSee('updated-full-client')
            ->assertSee('Suspended')
            ->assertSee('Asia/Dubai')
            ->assertSee('Updated Manager')
            ->assertSee('updated-manager@trimly.test')
            ->assertSee('Updated Main Branch')
            ->assertSee('456 Updated Street')
            ->assertSee('+962 6 000 0000')
            ->assertSee('Updated Brand')
            ->assertSee('#123456')
            ->assertSee('#654321');

        $tenant->refresh();
        $manager->refresh();
        $branch->refresh();

        $this->assertSame('Updated Full Client', $tenant->name);
        $this->assertSame('updated-full-client', $tenant->slug);
        $this->assertSame('suspended', $tenant->status);
        $this->assertFalse($tenant->is_active);
        $this->assertSame('Asia/Dubai', $tenant->settings['timezone'] ?? null);
        $this->assertSame('Updated Manager', $manager->name);
        $this->assertSame('updated-manager@trimly.test', $manager->email);
        $this->assertTrue(Hash::check('new-password-123', $manager->password));
        $this->assertSame('Updated Main Branch', $branch->name);
        $this->assertSame('456 Updated Street', $branch->address);
        $this->assertSame('+962 6 000 0000', $branch->phone);
        $this->assertDatabaseHas('website_settings', [
            'tenant_id' => $tenant->id,
            'key' => 'brand_name',
            'value' => 'Updated Brand',
        ]);
        $this->assertDatabaseHas('website_settings', [
            'tenant_id' => $tenant->id,
            'key' => 'primary_color',
            'value' => '#123456',
        ]);
        $this->assertDatabaseHas('website_settings', [
            'tenant_id' => $tenant->id,
            'key' => 'secondary_color',
            'value' => '#654321',
        ]);

        foreach (['branches', 'services', 'website'] as $feature) {
            $this->assertDatabaseHas('tenant_features', [
                'tenant_id' => $tenant->id,
                'feature' => $feature,
                'enabled' => true,
            ]);
        }

        foreach (['customers', 'staff', 'appointments', 'online_booking', 'payments', 'reports', 'notifications'] as $feature) {
            $this->assertDatabaseHas('tenant_features', [
                'tenant_id' => $tenant->id,
                'feature' => $feature,
                'enabled' => false,
            ]);
        }
    }

    public function test_blank_manager_password_preserves_existing_password(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $manager = $tenant->users()->where('role', 'manager')->firstOrFail();
        $originalPassword = $manager->password;
        $this->signInAsRoot();

        $response = $this->put("/trimly-root/clients/{$tenant->id}", [
            'name' => $tenant->name,
            'status' => $tenant->status,
            'timezone' => $tenant->settings['timezone'] ?? 'Asia/Amman',
            'manager_password' => '',
            'manager_password_confirmation' => '',
        ]);

        $response->assertRedirect();
        $manager->refresh();
        $this->assertSame($originalPassword, $manager->password);
    }

    public function test_all_unchecked_features_are_persisted_as_disabled(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $this->signInAsRoot();

        $response = $this->put("/trimly-root/clients/{$tenant->id}", [
            'name' => $tenant->name,
            'status' => $tenant->status,
            'timezone' => $tenant->settings['timezone'] ?? 'Asia/Amman',
            'features_present' => '1',
        ]);

        $response->assertRedirect();
        $this->assertSame(0, TenantFeature::where('tenant_id', $tenant->id)->where('enabled', true)->count());
    }

    public function test_root_can_open_edit_page(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $this->signInAsRoot();

        $response = $this->get("/trimly-root/clients/{$tenant->id}/edit");
        $response->assertOk();
        $response->assertSee('<form method="POST" action="'.route('platform.clients.update', $tenant).'"', false);
        $response->assertSee('Edit Client');
        $response->assertSee('name="name"', false);
        $response->assertSee('name="slug"', false);
        $response->assertSee('name="status"', false);
        $response->assertSee('name="timezone"', false);
        $response->assertSee('name="manager_name"', false);
        $response->assertSee('name="manager_email"', false);
        $response->assertSee('name="manager_password"', false);
        $response->assertSee('name="branch_name"', false);
        $response->assertSee('name="branch_address"', false);
        $response->assertSee('name="branch_phone"', false);
        $response->assertSee('name="brand_name"', false);
        $response->assertSee('name="primary_color"', false);
        $response->assertSee('name="secondary_color"', false);
        $response->assertSee('name="features_present"', false);
        $response->assertSee('name="features[]"', false);
        $response->assertSee('data-features-select-all', false);
        $response->assertSee('data-features-clear', false);
        $response->assertSee('data-feature-selection-count', false);
        $response->assertSee('value="'.$tenant->slug.'"', false);
        $response->assertSee('value="Trimly Demo"', false);
        $response->assertSee('value="demo@trimly.test"', false);
        $response->assertSee('value="Main Branch"', false);
        $response->assertSee('value="Trimly"', false);
        $response->assertSee('<option value="active" selected', false);
        $response->assertSee('<option value="Asia/Amman" selected', false);
        $response->assertSee($tenant->name);
        $response->assertSee('Save Changes');
        $response->assertSee('href="'.route('platform.clients.show', $tenant).'"', false);
        $response->assertSee('Cancel');
    }

    public function test_cancel_does_not_modify_database(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $this->signInAsRoot();

        $originalName = $tenant->name;

        $this->get("/trimly-root/clients/{$tenant->id}/edit")->assertOk();

        $response = $this->get("/trimly-root/clients/{$tenant->id}");
        $response->assertOk();
        $response->assertSee($originalName);

        $tenant->refresh();
        $this->assertSame($originalName, $tenant->name);
    }

    public function test_edit_page_shows_correct_status(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $tenant->update(['status' => 'suspended']);

        $this->signInAsRoot();

        $response = $this->get("/trimly-root/clients/{$tenant->id}/edit");
        $response->assertOk();
        $response->assertSee('<option value="suspended" selected', false);
        $response->assertSee('Suspended');
    }

    public function test_update_status_persists_and_displays(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $this->signInAsRoot();

        $response = $this->put("/trimly-root/clients/{$tenant->id}", [
            'name' => $tenant->name,
            'status' => 'suspended',
            'timezone' => $tenant->settings['timezone'] ?? 'Asia/Amman',
        ]);

        $this->followRedirects($response)->assertSee('Suspended');

        $response = $this->get('/trimly-root/clients');
        $response->assertOk();
        $response->assertSee('Suspended');
    }

    public function test_edit_page_includes_real_timezone_options(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $this->signInAsRoot();

        $response = $this->get("/trimly-root/clients/{$tenant->id}/edit");
        $response->assertOk();
        $response->assertSee('Asia/Amman');
        $response->assertSee('America/New_York');
        $response->assertSee('Europe/London');
        $response->assertSee('UTC');
    }

    public function test_edit_page_shows_existing_timezone_selected(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], ['timezone' => 'Europe/London'])]);

        $this->signInAsRoot();

        $response = $this->get("/trimly-root/clients/{$tenant->id}/edit");
        $response->assertOk();
        $response->assertSee('<option value="Europe/London" selected', false);
    }

    public function test_timezone_can_be_changed_and_saved(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $this->signInAsRoot();

        $response = $this->put("/trimly-root/clients/{$tenant->id}", [
            'name' => $tenant->name,
            'status' => 'active',
            'timezone' => 'Asia/Dubai',
        ]);

        $response->assertRedirect();

        $tenant->refresh();
        $this->assertSame('Asia/Dubai', $tenant->settings['timezone'] ?? null);
    }

    public function test_client_details_displays_saved_timezone(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], ['timezone' => 'Asia/Riyadh'])]);

        $this->signInAsRoot();

        $response = $this->get("/trimly-root/clients/{$tenant->id}");
        $response->assertOk();
        $response->assertSee('Asia/Riyadh');
    }

    public function test_reopening_edit_shows_saved_timezone(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $tenant->update(['settings' => array_merge($tenant->settings ?? [], ['timezone' => 'America/Chicago'])]);

        $this->signInAsRoot();

        $response = $this->get("/trimly-root/clients/{$tenant->id}/edit");
        $response->assertOk();
        $response->assertSee('<option value="America/Chicago" selected', false);
    }

    public function test_search_by_business_name_works(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/clients?search=' . urlencode($tenant->name));
        $response->assertOk();
        $response->assertSee($tenant->name);
    }

    public function test_search_by_manager_works(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $manager = $tenant->users()->where('role', 'manager')->first();
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/clients?search=' . urlencode($manager->name));
        $response->assertOk();
        $response->assertSee($tenant->name);
    }

    public function test_search_by_manager_email_works(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $manager = $tenant->users()->where('role', 'manager')->first();
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/clients?search=' . urlencode($manager->email));
        $response->assertOk();
        $response->assertSee($tenant->name);
    }

    public function test_status_filter_works(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $suspendedTenant = Tenant::factory()->create([
            'name' => 'Suspended Filter Client',
            'status' => 'suspended',
        ]);
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/clients?status=active');
        $response->assertOk();
        $response->assertSee($tenant->name);
        $response->assertDontSee($suspendedTenant->name);

        $response = $this->get('/trimly-root/clients?status=suspended');
        $response->assertOk();
        $response->assertSee($suspendedTenant->name);
        $response->assertDontSee($tenant->name);
    }

    public function test_combined_search_and_status_filter_works(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $tenant->update(['status' => 'active']);
        $otherTenant = Tenant::factory()->create([
            'name' => 'Other Suspended Client',
            'status' => 'suspended',
        ]);
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/clients?search=' . urlencode($tenant->name) . '&status=active');
        $response->assertOk();
        $response->assertSee('<strong>'.$tenant->name.'</strong>', false);
        $response->assertDontSee('<strong>'.$otherTenant->name.'</strong>', false);

        $response = $this->get('/trimly-root/clients?search=' . urlencode($tenant->name) . '&status=suspended');
        $response->assertOk();
        $response->assertDontSee('<strong>'.$tenant->name.'</strong>', false);
    }

    public function test_invalid_timezone_is_rejected_without_modifying_tenant(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $originalName = $tenant->name;
        $originalSettings = $tenant->settings;
        $this->signInAsRoot();

        $response = $this->put("/trimly-root/clients/{$tenant->id}", [
            'name' => 'Should Not Save',
            'status' => 'active',
            'timezone' => 'Not/A_Timezone',
        ]);

        $response->assertSessionHasErrors('timezone');
        $tenant->refresh();
        $this->assertSame($originalName, $tenant->name);
        $this->assertSame($originalSettings, $tenant->settings);
    }

    public function test_root_can_activate_deactivate_suspend_client(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $this->signInAsRoot();

        $this->post("/trimly-root/clients/{$tenant->id}/suspend")->assertRedirect();
        $this->assertDatabaseHas('tenants', ['id' => $tenant->id, 'status' => 'suspended', 'is_active' => false]);

        $this->post("/trimly-root/clients/{$tenant->id}/activate")->assertRedirect();
        $this->assertDatabaseHas('tenants', ['id' => $tenant->id, 'status' => 'active', 'is_active' => true]);

        $this->post("/trimly-root/clients/{$tenant->id}/deactivate")->assertRedirect();
        $this->assertDatabaseHas('tenants', ['id' => $tenant->id, 'status' => 'inactive', 'is_active' => false]);
    }

    public function test_root_can_provision_client_with_custom_domain(): void
    {
        $this->signInAsRoot();

        $response = $this->post('/trimly-root/clients', [
            'name' => 'Custom Domain Salon',
            'slug' => 'custom-domain-salon',
            'domain' => 'saloncustom.com',
            'manager_name' => 'Jane Manager',
            'manager_email' => 'jane@saloncustom.test',
            'manager_password' => 'Password123!',
            'manager_password_confirmation' => 'Password123!',
            'branch_name' => 'Main Salon',
            'features' => ['branches', 'customers', 'services', 'appointments'],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tenants', [
            'slug' => 'custom-domain-salon',
            'domain' => 'saloncustom.com',
        ]);
    }

    public function test_root_can_update_client_custom_domain(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $this->signInAsRoot();

        $response = $this->put("/trimly-root/clients/{$tenant->id}", [
            'name' => $tenant->name,
            'status' => 'active',
            'timezone' => 'Asia/Amman',
            'domain' => 'updated-domain.com',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'domain' => 'updated-domain.com',
        ]);
    }

    public function test_duplicate_custom_domain_is_rejected(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = Tenant::first();
        $tenantA->update(['domain' => 'taken-domain.com']);

        $tenantB = Tenant::factory()->create([
            'slug' => 'other-tenant',
            'domain' => null,
        ]);

        $this->signInAsRoot();

        $response = $this->put("/trimly-root/clients/{$tenantB->id}", [
            'name' => $tenantB->name,
            'status' => 'active',
            'timezone' => 'Asia/Amman',
            'domain' => 'taken-domain.com',
        ]);

        $response->assertSessionHasErrors(['domain']);
    }
}
