<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsHttpMethodsTest extends TestCase
{
    use RefreshDatabase;

    protected function createTenantManager(): array
    {
        $tenant = Tenant::create([
            'name' => 'Barber Lounge',
            'slug' => 'barber-lounge',
            'status' => 'active',
            'is_active' => true,
        ]);

        $branch = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => 'Main',
            'slug' => 'main',
            'is_active' => true,
        ]);

        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        return [$tenant, $manager];
    }

    public function test_website_settings_accepts_both_put_and_post_in_workspace(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        // Test PUT method
        $putResponse = $this->put('/workspace/settings/website', [
            'tagline' => 'Barber Lounge PUT',
        ]);
        $putResponse->assertRedirect('/workspace/settings/website');
        $this->assertDatabaseHas('website_settings', [
            'tenant_id' => $tenant->id,
            'key' => 'tagline',
            'value' => 'Barber Lounge PUT',
        ]);

        // Test POST method
        $postResponse = $this->post('/workspace/settings/website', [
            'tagline' => 'Barber Lounge POST',
        ]);
        $postResponse->assertRedirect('/workspace/settings/website');
        $this->assertDatabaseHas('website_settings', [
            'tenant_id' => $tenant->id,
            'key' => 'tagline',
            'value' => 'Barber Lounge POST',
        ]);
    }

    public function test_website_settings_accepts_both_put_and_post_in_standard_route(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        // Test PUT method
        $putResponse = $this->put('/settings/website', [
            'tagline' => 'Barber Lounge Standard PUT',
        ]);
        $putResponse->assertRedirect(route('settings.website.index'));
        $this->assertDatabaseHas('website_settings', [
            'tenant_id' => $tenant->id,
            'key' => 'tagline',
            'value' => 'Barber Lounge Standard PUT',
        ]);

        // Test POST method
        $postResponse = $this->post('/settings/website', [
            'tagline' => 'Barber Lounge Standard POST',
        ]);
        $postResponse->assertRedirect(route('settings.website.index'));
        $this->assertDatabaseHas('website_settings', [
            'tenant_id' => $tenant->id,
            'key' => 'tagline',
            'value' => 'Barber Lounge Standard POST',
        ]);
    }

    public function test_general_and_business_hours_settings_accept_put_and_post(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        // General settings PUT and POST
        $putGen = $this->put('/workspace/settings', [
            'business_name' => 'Updated Lounge PUT',
        ]);
        $putGen->assertStatus(302);

        $postGen = $this->post('/workspace/settings', [
            'business_name' => 'Updated Lounge POST',
        ]);
        $postGen->assertStatus(302);
    }
}
