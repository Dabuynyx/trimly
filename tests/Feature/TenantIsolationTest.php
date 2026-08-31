<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function signIn(?User $user = null): User
    {
        $user ??= User::factory()->create([
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->actingAs($user);

        return $user;
    }

    public function test_tenant_a_cannot_see_tenant_b_branches(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branchA = Branch::where('tenant_id', $tenantA->tenant_id)->first();

        $tenantB = Tenant::factory()->create();
        $branchB = Branch::factory()->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Tenant B Branch',
        ]);

        $userB = User::factory()->create([
            'tenant_id' => $tenantB->id,
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->enableFeaturesForTenant($tenantB->id);

        $this->signIn($tenantA);

        $response = $this->get('/branches');
        $response->assertOk();
        $response->assertSee($branchA->name);
        $response->assertDontSee('Tenant B Branch');
    }

    public function test_tenant_a_cannot_see_tenant_b_staff(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $tenantB = Tenant::factory()->create();
        $staffB = User::factory()->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Tenant B Staff',
        ]);

        $userB = User::factory()->create([
            'tenant_id' => $tenantB->id,
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->enableFeaturesForTenant($tenantB->id);

        $this->signIn($tenantA);

        $response = $this->get('/staff');
        $response->assertOk();
        $response->assertDontSee('Tenant B Staff');
    }

    public function test_tenant_a_cannot_see_tenant_b_customers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $tenantB = Tenant::factory()->create();
        $customerB = Customer::factory()->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Tenant B Customer',
        ]);

        $userB = User::factory()->create([
            'tenant_id' => $tenantB->id,
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->enableFeaturesForTenant($tenantB->id);

        $this->signIn($tenantA);

        $response = $this->get('/customers');
        $response->assertOk();
        $response->assertDontSee('Tenant B Customer');
    }

    public function test_tenant_a_cannot_see_tenant_b_services(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $tenantB = Tenant::factory()->create();
        $serviceB = Service::factory()->create([
            'tenant_id' => $tenantB->id,
            'name' => 'Tenant B Service',
        ]);

        $userB = User::factory()->create([
            'tenant_id' => $tenantB->id,
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->enableFeaturesForTenant($tenantB->id);

        $this->signIn($tenantA);

        $response = $this->get('/services');
        $response->assertOk();
        $response->assertDontSee('Tenant B Service');
    }

    public function test_tenant_a_cannot_see_tenant_b_appointments(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $tenantB = Tenant::factory()->create();
        $branchB = Branch::factory()->create(['tenant_id' => $tenantB->id]);
        $customerB = Customer::factory()->create(['tenant_id' => $tenantB->id]);
        $staffB = User::factory()->create(['tenant_id' => $tenantB->id]);
        $serviceB = Service::factory()->create(['tenant_id' => $tenantB->id]);

        $appointmentB = Appointment::factory()->create([
            'tenant_id' => $tenantB->id,
            'branch_id' => $branchB->id,
            'customer_id' => $customerB->id,
            'staff_id' => $staffB->id,
            'service_id' => $serviceB->id,
        ]);

        $userB = User::factory()->create([
            'tenant_id' => $tenantB->id,
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->enableFeaturesForTenant($tenantB->id);

        $this->signIn($tenantA);

        $response = $this->get('/appointments');
        $response->assertOk();
        $response->assertDontSee($customerB->name);
    }

    public function test_tenant_a_cannot_see_tenant_b_payments(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $tenantB = Tenant::factory()->create();
        $branchB = Branch::factory()->create(['tenant_id' => $tenantB->id]);
        $customerB = Customer::factory()->create(['tenant_id' => $tenantB->id]);
        $staffB = User::factory()->create(['tenant_id' => $tenantB->id]);
        $serviceB = Service::factory()->create(['tenant_id' => $tenantB->id]);
        $appointmentB = Appointment::factory()->create([
            'tenant_id' => $tenantB->id,
            'branch_id' => $branchB->id,
            'customer_id' => $customerB->id,
            'staff_id' => $staffB->id,
            'service_id' => $serviceB->id,
        ]);

        $paymentB = Payment::factory()->create([
            'tenant_id' => $tenantB->id,
            'appointment_id' => $appointmentB->id,
            'amount_cents' => 5000,
        ]);

        $userB = User::factory()->create([
            'tenant_id' => $tenantB->id,
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->enableFeaturesForTenant($tenantB->id);

        $this->signIn($tenantA);

        $response = $this->get('/payments');
        $response->assertOk();
        $response->assertDontSee('$50.00');
    }

    public function test_tenant_a_cannot_see_tenant_b_audit_logs(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $tenantB = Tenant::factory()->create();
        AuditLog::factory()->create([
            'tenant_id' => $tenantB->id,
            'event' => 'tenant_b_secret_event',
            'metadata' => null,
        ]);

        $userB = User::factory()->create([
            'tenant_id' => $tenantB->id,
            'password' => Hash::make('password'),
            'is_active' => true,
            'role' => 'manager',
        ]);

        $this->enableFeaturesForTenant($tenantB->id);

        $this->signIn($tenantA);

        $response = $this->get('/audit');
        $response->assertOk();
        $response->assertDontSee('tenant_b_secret_event');
    }

    protected function enableFeaturesForTenant(int $tenantId): void
    {
        $features = ['branches', 'staff', 'customers', 'services', 'appointments', 'payments'];
        foreach ($features as $feature) {
            TenantFeature::firstOrCreate([
                'tenant_id' => $tenantId,
                'feature' => $feature,
            ], [
                'enabled' => true,
            ]);
        }
    }
}
