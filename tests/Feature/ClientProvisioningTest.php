<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use App\Models\WebsiteSetting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientProvisioningTest extends TestCase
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

    public function test_root_can_open_provision_client_page_with_real_timezone_options(): void
    {
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/clients/create');

        $response->assertOk();
        $response->assertSee('id="timezone"', false);
        $response->assertSee('name="timezone"', false);
        $response->assertSee('required', false);
        $response->assertSee('<option value="Asia/Amman" selected', false);
        $response->assertSee('America/New_York');
        $response->assertSee('Europe/London');
        $response->assertSee('UTC');
    }

    public function test_root_can_provision_client(): void
    {
        $this->signInAsRoot();

        $response = $this->post('/trimly-root/clients', [
            'name' => 'Classic Cuts',
            'slug' => 'classic-cuts',
            'manager_name' => 'John Barber',
            'manager_email' => 'john@classiccuts.com',
            'manager_password' => 'password123',
            'manager_password_confirmation' => 'password123',
            'branch_name' => 'Main Shop',
            'branch_address' => '123 Main St',
            'branch_phone' => '+1 (555) 111-2222',
            'timezone' => 'America/New_York',
            'brand_name' => 'Classic Cuts',
            'primary_color' => '#5b4bff',
            'secondary_color' => '#4939e8',
            'features' => ['branches', 'customers', 'services', 'staff', 'appointments', 'payments', 'reports', 'website'],
        ]);

        $response->assertRedirect();
        $this->followRedirects($response)->assertSee('Classic Cuts');

        $tenant = Tenant::where('slug', 'classic-cuts')->firstOrFail();
        $this->assertNotNull($tenant);

        $owner = User::where('email', 'john@classiccuts.com')->firstOrFail();
        $this->assertEquals($tenant->id, $owner->tenant_id);
        $this->assertEquals('manager', $owner->role);

        $branch = Branch::where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertEquals('Main Shop', $branch->name);

        $features = TenantFeature::where('tenant_id', $tenant->id)->count();
        $this->assertGreaterThanOrEqual(8, $features);
    }

    public function test_provisioned_client_can_log_into_manager_dashboard(): void
    {
        $this->signInAsRoot();

        $this->post('/trimly-root/clients', [
            'name' => 'Classic Cuts',
            'slug' => 'classic-cuts-2',
            'manager_name' => 'John Barber',
            'manager_email' => 'john2@classiccuts.com',
            'manager_password' => 'password123',
            'manager_password_confirmation' => 'password123',
            'branch_name' => 'Main Shop',
            'branch_address' => '',
            'branch_phone' => '',
            'timezone' => 'UTC',
            'brand_name' => 'Classic Cuts',
            'primary_color' => '#5b4bff',
            'secondary_color' => '#4939e8',
            'features' => ['branches', 'customers', 'services', 'staff', 'appointments'],
        ]);

        $this->post('/workspace/logout');

        $response = $this->post('/workspace/login', [
            'email' => 'john2@classiccuts.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/workspace/dashboard');
    }

    public function test_provisioned_client_defaults_to_asia_amman_timezone(): void
    {
        $this->signInAsRoot();

        $this->post('/trimly-root/clients', [
            'name' => 'Amman Cuts',
            'slug' => 'amman-cuts',
            'manager_name' => 'Amman Barber',
            'manager_email' => 'amman@classiccuts.com',
            'manager_password' => 'password123',
            'manager_password_confirmation' => 'password123',
            'branch_name' => 'Main Shop',
            'branch_address' => '',
            'branch_phone' => '',
            'brand_name' => 'Amman Cuts',
            'primary_color' => '#5b4bff',
            'secondary_color' => '#4939e8',
            'features' => ['branches', 'customers', 'services', 'staff', 'appointments'],
        ]);

        $tenant = Tenant::where('slug', 'amman-cuts')->firstOrFail();
        $this->assertSame('Asia/Amman', $tenant->settings['timezone'] ?? null);
    }
}
