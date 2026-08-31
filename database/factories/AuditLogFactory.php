<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'user_id' => User::factory(),
            'event' => fake()->randomElement(['created', 'updated', 'deleted', 'login', 'logout']),
            'auditable_type' => fake()->randomElement(['App\Models\Branch', 'App\Models\Customer', 'App\Models\Service', 'App\Models\Appointment']),
            'auditable_id' => fake()->numberBetween(1, 100),
            'metadata' => ['foo' => 'bar'],
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }
}
