<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_dashboard_loads_for_authenticated_user(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertViewIs('dashboard.index');
    }

    public function test_dashboard_shows_tenant_business_name_and_manager_label(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee($user->tenant->name);
        $response->assertSee('Manager');
        $response->assertSee($user->name);
    }

    public function test_dashboard_greeting_uses_authenticated_user_name(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Good to see you, ' . $user->name . '.');
    }

    public function test_dashboard_shows_correct_tenant_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $user->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $user->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $user->tenant_id]);
        $staff = User::factory()->create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
        ]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->setTimezone($user->tenant->settings['timezone'] ?? 'UTC')->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'confirmed',
        ]);

        $this->signIn($user);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee($customer->name);
        $response->assertSee($service->name);
        $response->assertSee($staff->name);
    }

    public function test_dashboard_respects_feature_toggles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        TenantFeature::where('tenant_id', $user->tenant_id)
            ->where('feature', 'appointments')
            ->update(['enabled' => false]);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee("Today's schedule");
        $response->assertDontSee('Book appointment');
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_tenant_isolation_business_name(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $tenantB = Tenant::factory()->create(['name' => 'Classic Cuts']);
        $userB = User::factory()->create([
            'tenant_id' => $tenantB->id,
            'password' => Hash::make('password'),
            'is_active' => true,
            'role' => 'manager',
        ]);

        $this->enableFeaturesForTenant($tenantB->id);

        $this->signIn($tenantA);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee($tenantA->tenant->name);
        $response->assertDontSee('Classic Cuts');
    }

    public function test_dashboard_manager_role_label_is_manager(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Manager');
        $response->assertDontSee('>owner<');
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
