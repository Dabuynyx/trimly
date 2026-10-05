<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingsNavigationAndLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function createTenantManager(): array
    {
        $tenant = Tenant::create([
            'name' => 'Barbershop Test',
            'slug' => 'barbershop-test',
            'status' => 'active',
            'is_active' => true,
        ]);

        $branch = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => 'Main Branch',
            'slug' => 'main-branch',
            'is_active' => true,
        ]);

        $manager = User::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => 'Manager User',
            'email' => 'manager@test.test',
            'password' => Hash::make('password123'),
            'role' => 'manager',
            'is_active' => true,
        ]);

        return [$tenant, $manager, $branch];
    }

    public function test_persistent_settings_navigation_appears_on_general_settings(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $response = $this->get('/settings');
        $response->assertOk();
        $response->assertSee('settings-header-card', false);
        $response->assertSee('General &amp; Policies', false);
        $response->assertSee('Features');
        $response->assertSee('Business Hours');
        $response->assertSee('Website &amp; Branding', false);
    }

    public function test_persistent_settings_navigation_appears_on_features_settings(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $response = $this->get('/settings/features');
        $response->assertOk();
        $response->assertSee('settings-header-card', false);
        $response->assertSee('General &amp; Policies', false);
        $response->assertSee('Features');
        $response->assertSee('Business Hours');
        $response->assertSee('Website &amp; Branding', false);
        $response->assertSee('settings-ios-toggle', false);
    }

    public function test_persistent_settings_navigation_appears_on_business_hours(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $response = $this->get('/settings/business-hours');
        $response->assertOk();
        $response->assertSee('settings-header-card', false);
        $response->assertSee('General &amp; Policies', false);
        $response->assertSee('Business Hours');
        $response->assertSee('Website &amp; Branding', false);
        $response->assertSee('Weekly Schedule');
    }

    public function test_persistent_settings_navigation_appears_on_website_settings(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $response = $this->get('/settings/website');
        $response->assertOk();
        $response->assertSee('settings-header-card', false);
        $response->assertSee('General &amp; Policies', false);
        $response->assertSee('Business Hours');
        $response->assertSee('Website &amp; Branding', false);
        $response->assertSee('Custom Domain Setup');
    }

    public function test_sidebar_dynamically_reflects_toggled_branches_feature(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        // Initially branches are enabled by default
        $response = $this->get('/settings');
        $response->assertOk();
        $this->assertTrue($manager->hasFeature('branches'));
        $this->assertTrue($manager->workspace->hasFeature('branches'));

        // Toggle branches feature off
        $updateResponse = $this->post('/settings/features', [
            'features_present' => '1',
            'features' => ['customers', 'services'], // branches is excluded
        ]);
        $updateResponse->assertRedirect(route('settings.index'));

        // Fresh request
        $freshResponse = $this->get('/settings');
        $freshResponse->assertOk();
        $this->assertFalse($manager->fresh()->hasFeature('branches'));
        $this->assertFalse($manager->fresh()->workspace->hasFeature('branches'));
    }

    public function test_view_mode_toggle_and_single_scroll_container_are_rendered(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $response = $this->get('/settings');
        $response->assertOk();
        $response->assertSee('settings-view-mode-toggle', false);
        $response->assertSee('btn-view-mode-tabbed', false);
        $response->assertSee('btn-view-mode-scroll', false);
        $response->assertSee('settings-single-scroll-container', false);
        $response->assertSee('features-section', false);
        $response->assertSee('business-hours-section', false);
        $response->assertSee('website-section', false);
    }
}
