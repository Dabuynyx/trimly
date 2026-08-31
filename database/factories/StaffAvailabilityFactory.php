<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\StaffAvailability;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaffAvailability>
 */
class StaffAvailabilityFactory extends Factory
{
    protected $model = StaffAvailability::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'user_id' => User::factory(),
            'branch_id' => Branch::factory(),
            'day_of_week' => fake()->randomElement(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']),
            'is_working' => true,
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
        ];
    }
}
