<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    public function definition(): array
    {
        $date = fake()->dateTimeBetween('-1 month', '+1 month');
        $start = fake()->time('H:i');
        $end = fake()->time('H:i', $start);

        return [
            'tenant_id' => Tenant::factory(),
            'branch_id' => Branch::factory(),
            'customer_id' => Customer::factory(),
            'staff_id' => User::factory(),
            'service_id' => Service::factory(),
            'date' => $date->format('Y-m-d'),
            'start_time' => $start,
            'end_time' => $end,
            'status' => \App\Enums\AppointmentStatus::Pending->value,
            'price_cents' => fake()->numberBetween(1000, 50000),
            'notes' => fake()->optional()->sentence(),
            'created_by' => User::factory(),
        ];
    }
}
