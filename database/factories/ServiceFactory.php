<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Service;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'branch_id' => Branch::factory(),
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(),
            'duration_minutes' => fake()->numberBetween(15, 120),
            'price_cents' => fake()->numberBetween(1000, 50000),
            'status' => \App\Enums\ServiceStatus::Active->value,
        ];
    }
}
