<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'appointment_id' => Appointment::factory(),
            'amount_cents' => fake()->numberBetween(1000, 50000),
            'method' => fake()->randomElement(['cash', 'card', 'other']),
            'status' => \App\Enums\PaymentStatus::Paid->value,
            'paid_at' => fake()->dateTime(),
            'recorded_by' => User::factory(),
        ];
    }
}
