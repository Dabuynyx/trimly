<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerTest extends TestCase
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

    public function test_authenticated_user_can_view_customers(): void
    {
        $this->signIn();

        $response = $this->get('/customers');

        $response->assertOk();
        $response->assertViewIs('customers.index');
    }

    public function test_manager_can_create_customer(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->post('/customers', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '+1 (555) 123-4567',
            'status' => 'active',
            'branch_id' => '',
        ]);

        $response->assertRedirect('/customers');
        $this->followRedirects($response)->assertSee('John Doe');

        $this->assertDatabaseHas('customers', [
            'name' => 'John Doe',
            'tenant_id' => $user->tenant_id,
            'status' => 'active',
        ]);
    }

    public function test_customers_are_scoped_to_tenant(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $otherTenant = Tenant::factory()->create();
        Customer::factory()->create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Other Tenant Customer',
        ]);

        $this->signIn($owner);

        $response = $this->get('/customers');
        $response->assertDontSee('Other Tenant Customer');
    }
}
