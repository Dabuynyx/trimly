<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PaymentTest extends TestCase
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

    public function test_authenticated_user_can_view_payments(): void
    {
        $this->signIn();

        $response = $this->get('/payments');

        $response->assertOk();
        $response->assertViewIs('payments.index');
    }

    public function test_manager_can_record_payment(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $appointment = Appointment::factory()->create(['tenant_id' => $user->tenant_id]);

        $this->signIn($user);

        $response = $this->post('/payments', [
            'appointment_id' => $appointment->id,
            'amount_cents' => 2500,
            'method' => 'cash',
            'status' => 'paid',
            'paid_at' => now()->format('Y-m-d\TH:i'),
        ]);

        $response->assertRedirect('/payments');
        $this->followRedirects($response)->assertSee('Payment recorded successfully.');

        $this->assertDatabaseHas('payments', [
            'appointment_id' => $appointment->id,
            'amount_cents' => 2500,
            'tenant_id' => $user->tenant_id,
        ]);
    }
}
