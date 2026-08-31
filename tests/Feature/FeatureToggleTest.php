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

class FeatureToggleTest extends TestCase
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

    public function test_disabling_feature_blocks_direct_route_access(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        TenantFeature::where('tenant_id', $user->tenant_id)
            ->where('feature', 'appointments')
            ->update(['enabled' => false]);

        $this->get('/appointments')->assertStatus(403);
        $this->get('/appointments/create')->assertStatus(403);
    }

    public function test_disabling_appointments_hides_from_dashboard(): void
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

    public function test_disabling_customers_hides_customer_kpi_and_quick_action(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        TenantFeature::where('tenant_id', $user->tenant_id)
            ->where('feature', 'customers')
            ->update(['enabled' => false]);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('Customers');
        $response->assertDontSee('Add customer');
    }

    public function test_data_preserved_when_feature_disabled_and_re_enable(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $customer = Customer::factory()->create(['tenant_id' => $user->tenant_id]);

        TenantFeature::where('tenant_id', $user->tenant_id)
            ->where('feature', 'customers')
            ->update(['enabled' => false]);

        $this->assertDatabaseHas('customers', ['id' => $customer->id]);

        TenantFeature::where('tenant_id', $user->tenant_id)
            ->where('feature', 'customers')
            ->update(['enabled' => true]);

        $this->get('/dashboard')->assertSee('Customers');
    }

    public function test_cross_tenant_feature_isolation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $otherTenant = Tenant::factory()->create();
        $otherUser = User::factory()->create([
            'tenant_id' => $otherTenant->id,
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        TenantFeature::updateOrCreate([
            'tenant_id' => $otherTenant->id,
            'feature' => 'appointments',
        ], [
            'enabled' => false,
        ]);
        TenantFeature::updateOrCreate([
            'tenant_id' => $otherTenant->id,
            'feature' => 'customers',
        ], [
            'enabled' => true,
        ]);

        $this->assertTrue($owner->hasFeature('appointments'));

        $this->signIn($otherUser);
        $this->get('/appointments')->assertStatus(403);
        $this->get('/customers')->assertOk();
    }
}
