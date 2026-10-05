<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use App\Services\FeatureCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantFeatureSettingsTest extends TestCase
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

        return [$tenant, $manager];
    }

    public function test_manager_can_view_features_on_settings_page(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $response = $this->get('/settings/features');

        $response->assertOk();
        $response->assertSee('Features');
        $response->assertSee('Enable or disable features for your workspace');

        foreach (FeatureCatalog::names() as $key => $name) {
            $response->assertSee($name);
        }
    }

    public function test_manager_can_update_features_without_validation_errors(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        // Submit form selecting 3 specific features
        $response = $this->post('/settings/features', [
            'features_present' => '1',
            'features' => ['branches', 'customers', 'services'],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success', 'Features updated successfully.');

        // Verify selected features are enabled
        $this->assertDatabaseHas('tenant_features', [
            'tenant_id' => $tenant->id,
            'feature' => 'branches',
            'enabled' => true,
        ]);
        $this->assertDatabaseHas('tenant_features', [
            'tenant_id' => $tenant->id,
            'feature' => 'customers',
            'enabled' => true,
        ]);
        $this->assertDatabaseHas('tenant_features', [
            'tenant_id' => $tenant->id,
            'feature' => 'services',
            'enabled' => true,
        ]);

        // Verify unselected features are disabled
        $this->assertDatabaseHas('tenant_features', [
            'tenant_id' => $tenant->id,
            'feature' => 'appointments',
            'enabled' => false,
        ]);
        $this->assertDatabaseHas('tenant_features', [
            'tenant_id' => $tenant->id,
            'feature' => 'payments',
            'enabled' => false,
        ]);
        $this->assertDatabaseHas('tenant_features', [
            'tenant_id' => $tenant->id,
            'feature' => 'reports',
            'enabled' => false,
        ]);

        // Verify audit log
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'features_updated',
            'user_id' => $manager->id,
        ]);
    }

    public function test_manager_can_disable_all_features(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $response = $this->post('/settings/features', [
            'features_present' => '1',
            'features' => [],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('settings.index'));

        // All features should be disabled
        $this->assertSame(0, TenantFeature::where('tenant_id', $tenant->id)->where('enabled', true)->count());
    }

    public function test_invalid_feature_keys_are_rejected(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $response = $this->post('/settings/features', [
            'features_present' => '1',
            'features' => ['non_existent_feature_123'],
        ]);

        $response->assertSessionHasErrors(['features.0']);
    }
}
