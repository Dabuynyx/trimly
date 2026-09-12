<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\StaffAvailability;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use App\Models\WebsiteSetting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantSecurityAndScopingTest extends TestCase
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

    public function test_cannot_create_appointment_with_cross_tenant_branch(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = Tenant::where('slug', 'trimly-demo')->first();
        $managerA = $tenantA->users()->where('role', 'manager')->first();
        $branchA = $tenantA->branches()->first();
        $customerA = Customer::create([
            'tenant_id' => $tenantA->id,
            'name' => 'Customer A',
            'email' => 'customera@test.com',
            'phone' => '1112223333',
        ]);
        $serviceA = Service::create([
            'tenant_id' => $tenantA->id,
            'name' => 'Haircut',
            'duration_minutes' => 30,
            'price_cents' => 2500,
        ]);

        // Tenant B
        $tenantB = Tenant::create([
            'slug' => 'tenant-b',
            'name' => 'Tenant B',
            'status' => 'active',
            'is_active' => true,
        ]);
        $branchB = Branch::create([
            'tenant_id' => $tenantB->id,
            'name' => 'Branch B',
            'slug' => 'branch-b',
            'is_active' => true,
        ]);

        $this->actingAs($managerA);

        $response = $this->post('/appointments', [
            'branch_id' => $branchB->id, // belongs to Tenant B!
            'customer_id' => $customerA->id,
            'staff_id' => $managerA->id,
            'service_id' => $serviceA->id,
            'appointment_date' => now()->addDays(2)->format('Y-m-d'),
            'appointment_time' => '10:00',
            'status' => 'confirmed',
        ]);

        $response->assertSessionHasErrors('branch_id');
    }

    public function test_cannot_create_appointment_with_cross_tenant_customer(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = Tenant::where('slug', 'trimly-demo')->first();
        $managerA = $tenantA->users()->where('role', 'manager')->first();
        $branchA = $tenantA->branches()->first();
        $serviceA = Service::create([
            'tenant_id' => $tenantA->id,
            'name' => 'Haircut',
            'duration_minutes' => 30,
            'price_cents' => 2500,
        ]);

        // Tenant B customer
        $tenantB = Tenant::create([
            'slug' => 'tenant-b-cust',
            'name' => 'Tenant B Cust',
            'status' => 'active',
            'is_active' => true,
        ]);
        $customerB = Customer::create([
            'tenant_id' => $tenantB->id,
            'name' => 'Customer B',
            'email' => 'customerb@test.com',
            'phone' => '1234567890',
        ]);

        $this->actingAs($managerA);

        $response = $this->post('/appointments', [
            'branch_id' => $branchA->id,
            'customer_id' => $customerB->id, // foreign customer!
            'staff_id' => $managerA->id,
            'service_id' => $serviceA->id,
            'appointment_date' => now()->addDays(2)->format('Y-m-d'),
            'appointment_time' => '10:00',
            'status' => 'confirmed',
        ]);

        $response->assertSessionHasErrors('customer_id');
    }

    public function test_cannot_create_customer_with_cross_tenant_branch(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = Tenant::where('slug', 'trimly-demo')->first();
        $managerA = $tenantA->users()->where('role', 'manager')->first();

        $tenantB = Tenant::create([
            'slug' => 'tenant-b-branch',
            'name' => 'Tenant B Branch',
            'status' => 'active',
            'is_active' => true,
        ]);
        $branchB = Branch::create([
            'tenant_id' => $tenantB->id,
            'name' => 'Branch B',
            'slug' => 'branch-b',
            'is_active' => true,
        ]);

        $this->actingAs($managerA);

        $response = $this->post('/customers', [
            'name' => 'John Doe',
            'email' => 'johndoe@example.com',
            'phone' => '555-1234',
            'branch_id' => $branchB->id, // foreign branch!
        ]);

        $response->assertSessionHasErrors('branch_id');
    }

    public function test_cannot_create_service_with_cross_tenant_branch(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = Tenant::where('slug', 'trimly-demo')->first();
        $managerA = $tenantA->users()->where('role', 'manager')->first();

        $tenantB = Tenant::create([
            'slug' => 'tenant-b-service',
            'name' => 'Tenant B Service',
            'status' => 'active',
            'is_active' => true,
        ]);
        $branchB = Branch::create([
            'tenant_id' => $tenantB->id,
            'name' => 'Branch B',
            'slug' => 'branch-b',
            'is_active' => true,
        ]);

        $this->actingAs($managerA);

        $response = $this->post('/services', [
            'name' => 'Deluxe Haircut',
            'duration_minutes' => 45,
            'price' => '35.00',
            'branch_id' => $branchB->id, // foreign branch!
        ]);

        $response->assertSessionHasErrors('branch_id');
    }

    public function test_staff_availability_idor_prevention(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = Tenant::where('slug', 'trimly-demo')->first();
        $managerA = $tenantA->users()->where('role', 'manager')->first();

        $tenantB = Tenant::create([
            'slug' => 'tenant-b-avail',
            'name' => 'Tenant B Avail',
            'status' => 'active',
            'is_active' => true,
        ]);
        $branchB = Branch::create([
            'tenant_id' => $tenantB->id,
            'name' => 'Branch B',
            'slug' => 'branch-b',
            'is_active' => true,
        ]);
        $staffB = User::factory()->create([
            'tenant_id' => $tenantB->id,
            'branch_id' => $branchB->id,
            'role' => 'staff',
            'is_active' => true,
        ]);
        $availB = StaffAvailability::create([
            'tenant_id' => $tenantB->id,
            'user_id' => $staffB->id,
            'branch_id' => $branchB->id,
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'is_working' => true,
        ]);

        $this->actingAs($managerA);

        // Manager A tries to delete staff B's availability
        $response = $this->delete("/staff/{$staffB->id}/availability/{$availB->id}");
        $response->assertForbidden();

        $this->assertDatabaseHas('staff_availability', ['id' => $availB->id]);
    }

    public function test_reserved_slugs_are_rejected_in_client_creation(): void
    {
        $this->signInAsRoot();

        $response = $this->post('/trimly-root/clients', [
            'name' => 'Login Barbershop',
            'slug' => 'login', // reserved!
            'domain' => null,
            'manager_name' => 'Bob Manager',
            'manager_email' => 'bob@loginshop.test',
            'manager_password' => 'password123',
            'manager_password_confirmation' => 'password123',
            'branch_name' => 'Main',
            'timezone' => 'UTC',
            'features' => ['appointments', 'customers'],
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_reserved_slugs_are_rejected_in_public_registration(): void
    {
        $response = $this->post('/register', [
            'name' => 'Admin Person',
            'email' => 'adminperson@test.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'business_name' => 'Dashboard Shop',
            'slug' => 'dashboard', // reserved!
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_custom_domain_validation_and_normalization(): void
    {
        $this->signInAsRoot();

        // 1. Invalid domain with protocol or URI path
        $response = $this->post('/trimly-root/clients', [
            'name' => 'Custom Domain Shop',
            'slug' => 'valid-slug-test',
            'domain' => 'https://not-a-domain.com/path',
            'manager_name' => 'Bob Manager',
            'manager_email' => 'bob@customdomain.test',
            'manager_password' => 'password123',
            'manager_password_confirmation' => 'password123',
            'branch_name' => 'Main',
            'timezone' => 'UTC',
            'features' => ['appointments'],
        ]);

        $response->assertSessionHasErrors('domain');

        // 2. Valid domain gets lowercased and trimmed
        $responseValid = $this->post('/trimly-root/clients', [
            'name' => 'Custom Domain Shop 2',
            'slug' => 'valid-slug-test-2',
            'domain' => '  BARBERSHOP.TEST.COM  ',
            'manager_name' => 'Bob Manager 2',
            'manager_email' => 'bob2@customdomain.test',
            'manager_password' => 'password123',
            'manager_password_confirmation' => 'password123',
            'branch_name' => 'Main',
            'timezone' => 'UTC',
            'features' => ['appointments'],
        ]);

        $responseValid->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tenants', [
            'slug' => 'valid-slug-test-2',
            'domain' => 'barbershop.test.com',
        ]);
    }

    public function test_client_destroy_route_is_not_registered(): void
    {
        $this->signInAsRoot();

        $tenant = Tenant::factory()->create();

        $response = $this->delete("/trimly-root/clients/{$tenant->id}");

        // Since destroy is excluded from Route::resource, DELETE returns 405 Method Not Allowed
        $response->assertStatus(405);
    }

    public function test_public_website_renders_real_html_breaks(): void
    {
        $tenant = Tenant::factory()->create([
            'slug' => 'breaks-test',
            'name' => 'Breaks Barbershop',
            'status' => 'active',
            'is_active' => true,
        ]);

        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'about_text',
            'value' => "First line.\nSecond line with <b>escaped html</b>.",
        ]);

        $response = $this->get('/breaks-test');
        $response->assertOk();

        // Must contain unescaped <br /> tag, not &lt;br /&gt;
        $response->assertSee('<br />', false);
        $response->assertDontSee('&lt;br /&gt;', false);
        // And raw user HTML must remain escaped
        $response->assertSee('&lt;b&gt;escaped html&lt;/b&gt;', false);
        $response->assertDontSee('<b>escaped html</b>', false);
    }

    public function test_user_has_feature_memoization(): void
    {
        $tenant = Tenant::create([
            'name' => 'Memo Tenant',
            'slug' => 'memo-tenant',
            'status' => 'active',
            'is_active' => true,
        ]);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        TenantFeature::updateOrCreate(
            ['tenant_id' => $tenant->id, 'feature' => 'appointments'],
            ['enabled' => true]
        );

        $this->assertTrue($user->hasFeature('appointments'));
        $this->assertFalse($user->hasFeature('analytics'));
    }

    public function test_public_website_resolution_by_custom_domain(): void
    {
        $tenant = Tenant::create([
            'slug' => 'custom-dom-slug',
            'domain' => 'barbercustom.example.com',
            'name' => 'Custom Barber',
            'status' => 'active',
            'is_active' => true,
        ]);

        TenantFeature::updateOrCreate(
            ['tenant_id' => $tenant->id, 'feature' => 'website'],
            ['enabled' => true]
        );

        // Resolved by custom domain
        $response = $this->get('/barbercustom.example.com');
        $response->assertOk();
        $response->assertSee('Custom Barber');

        // Resolved by slug
        $responseSlug = $this->get('/custom-dom-slug');
        $responseSlug->assertOk();
        $responseSlug->assertSee('Custom Barber');
    }

    public function test_public_website_blocks_inactive_suspended_or_disabled_website(): void
    {
        // 1. Inactive tenant
        $inactiveTenant = Tenant::create([
            'slug' => 'inactive-shop',
            'name' => 'Inactive Shop',
            'status' => 'inactive',
            'is_active' => false,
        ]);
        TenantFeature::updateOrCreate(
            ['tenant_id' => $inactiveTenant->id, 'feature' => 'website'],
            ['enabled' => true]
        );
        $this->get('/inactive-shop')->assertNotFound();

        // 2. Suspended tenant
        $suspendedTenant = Tenant::create([
            'slug' => 'suspended-shop',
            'name' => 'Suspended Shop',
            'status' => 'suspended',
            'is_active' => false,
        ]);
        TenantFeature::updateOrCreate(
            ['tenant_id' => $suspendedTenant->id, 'feature' => 'website'],
            ['enabled' => true]
        );
        $this->get('/suspended-shop')->assertNotFound();

        // 3. Active tenant with website feature disabled but booking enabled -> redirects to booking
        $noWebsiteTenant = Tenant::create([
            'slug' => 'no-website-shop',
            'name' => 'No Website Shop',
            'status' => 'active',
            'is_active' => true,
        ]);
        TenantFeature::updateOrCreate(
            ['tenant_id' => $noWebsiteTenant->id, 'feature' => 'online_booking'],
            ['enabled' => true]
        );
        TenantFeature::updateOrCreate(
            ['tenant_id' => $noWebsiteTenant->id, 'feature' => 'website'],
            ['enabled' => false]
        );
        // website feature disabled or missing
        $response = $this->get('/no-website-shop');
        $response->assertRedirect('/booking/no-website-shop');

        // 4. Active tenant with website and booking both disabled -> 404
        $nothingEnabledTenant = Tenant::create([
            'slug' => 'nothing-enabled-shop',
            'name' => 'Nothing Enabled',
            'status' => 'active',
            'is_active' => true,
        ]);
        TenantFeature::updateOrCreate(
            ['tenant_id' => $nothingEnabledTenant->id, 'feature' => 'website'],
            ['enabled' => false]
        );
        TenantFeature::updateOrCreate(
            ['tenant_id' => $nothingEnabledTenant->id, 'feature' => 'online_booking'],
            ['enabled' => false]
        );
        $this->get('/nothing-enabled-shop')->assertNotFound();
    }

    public function test_auto_slug_generation_in_public_registration_skips_reserved_slugs(): void
    {
        // If someone registers business named "Dashboard" or "Appointments"
        $response = $this->post('/register', [
            'name' => 'Dashboard Owner',
            'email' => 'dashowner@test.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'business_name' => 'Dashboard',
        ]);

        $response->assertRedirect('/dashboard');

        // The tenant created must NOT have the reserved slug 'dashboard', but 'dashboard-1'
        $this->assertDatabaseHas('tenants', [
            'slug' => 'dashboard-1',
            'name' => 'Dashboard',
        ]);
    }
}
