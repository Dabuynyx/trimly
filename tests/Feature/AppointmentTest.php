<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AppointmentTest extends TestCase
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

    public function test_authenticated_user_can_view_appointments(): void
    {
        $this->signIn();

        $response = $this->get('/appointments');

        $response->assertOk();
        $response->assertViewIs('appointments.index');
    }

    public function test_manager_can_create_appointment(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = \App\Models\Branch::where('tenant_id', $user->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $user->tenant_id]);
        $staff = User::factory()->create(['tenant_id' => $user->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $user->tenant_id]);

        $this->signIn($user);

        $response = $this->post('/appointments', [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'pending',
            'price_cents' => 2500,
            'notes' => '',
        ]);

        $response->assertRedirect('/appointments');
        $this->followRedirects($response)->assertSee('Appointment created successfully.');

        $this->assertDatabaseHas('appointments', [
            'tenant_id' => $user->tenant_id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
        ]);
    }

    public function test_double_booking_prevention(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = \App\Models\Branch::where('tenant_id', $user->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $user->tenant_id]);
        $staff = User::factory()->create(['tenant_id' => $user->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $user->tenant_id]);

        $this->signIn($user);

        $this->post('/appointments', [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'confirmed',
            'price_cents' => 2500,
            'notes' => '',
        ]);

        $response = $this->post('/appointments', [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:30',
            'end_time' => '11:30',
            'status' => 'pending',
            'price_cents' => 2500,
            'notes' => '',
        ]);

        $response->assertSessionHasErrors('start_time');
    }

    public function test_past_date_rejection(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = \App\Models\Branch::where('tenant_id', $user->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $user->tenant_id]);
        $staff = User::factory()->create(['tenant_id' => $user->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $user->tenant_id]);

        $this->signIn($user);

        $response = $this->post('/appointments', [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->subDay()->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'pending',
            'price_cents' => 2500,
            'notes' => '',
        ]);

        $response->assertSessionHasErrors('date');
    }

    public function test_appointment_availability_validation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = \App\Models\Branch::where('tenant_id', $user->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $user->tenant_id]);
        $staff = User::factory()->create(['tenant_id' => $user->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $user->tenant_id]);

        $this->signIn($user);

        $response = $this->post('/appointments', [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '11:00',
            'end_time' => '10:00',
            'status' => 'pending',
            'price_cents' => 2500,
            'notes' => '',
        ]);

        $response->assertSessionHasErrors('end_time');
    }
}
