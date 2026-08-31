<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ServiceTest extends TestCase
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

    public function test_authenticated_user_can_view_services(): void
    {
        $this->signIn();

        $response = $this->get('/services');

        $response->assertOk();
        $response->assertViewIs('services.index');
    }

    public function test_manager_can_create_service(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->post('/services', [
            'name' => 'Haircut',
            'description' => 'Classic haircut',
            'duration_minutes' => 30,
            'price_cents' => 2500,
            'status' => 'active',
            'branch_id' => '',
        ]);

        $response->assertRedirect('/services');
        $this->followRedirects($response)->assertSee('Haircut');

        $this->assertDatabaseHas('services', [
            'name' => 'Haircut',
            'tenant_id' => $user->tenant_id,
            'price_cents' => 2500,
        ]);
    }
}
