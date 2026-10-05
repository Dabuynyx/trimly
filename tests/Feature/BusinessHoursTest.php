<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BusinessHour;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BusinessHoursTest extends TestCase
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

    public function test_business_hours_can_be_configured(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $user->tenant_id)->first();
        $this->signIn($user);

        $response = $this->post('/settings/business-hours', [
            'branch_id' => $branch->id,
            'hours' => [
                [
                    'day_of_week' => 'monday',
                    'is_closed' => false,
                    'open_time' => '09:00',
                    'close_time' => '17:00',
                ],
                [
                    'day_of_week' => 'tuesday',
                    'is_closed' => true,
                    'open_time' => null,
                    'close_time' => null,
                ],
            ],
        ]);

        $response->assertRedirect('/settings/business-hours');
        $this->followRedirects($response)->assertSee('Business hours saved successfully.');

        $this->assertDatabaseHas('business_hours', [
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
            'day_of_week' => 'monday',
            'is_closed' => false,
            'open_time' => '09:00',
            'close_time' => '17:00',
        ]);

        // Verify times are preserved even when marked closed
        $this->post('/settings/business-hours', [
            'branch_id' => $branch->id,
            'hours' => [
                [
                    'day_of_week' => 'monday',
                    'is_closed' => true,
                    'open_time' => '09:00',
                    'close_time' => '17:00',
                ],
            ],
        ]);

        $this->assertDatabaseHas('business_hours', [
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
            'day_of_week' => 'monday',
            'is_closed' => true,
            'open_time' => '09:00',
            'close_time' => '17:00',
        ]);

        // Verify reopening day keeps the times
        $this->post('/settings/business-hours', [
            'branch_id' => $branch->id,
            'hours' => [
                [
                    'day_of_week' => 'monday',
                    'is_closed' => false,
                    'open_time' => '09:00',
                    'close_time' => '17:00',
                ],
            ],
        ]);

        $this->assertDatabaseHas('business_hours', [
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
            'day_of_week' => 'monday',
            'is_closed' => false,
            'open_time' => '09:00',
            'close_time' => '17:00',
        ]);
    }

    public function test_business_hours_are_branch_specific(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch1 = Branch::where('tenant_id', $user->tenant_id)->first();
        $branch2 = Branch::factory()->create(['tenant_id' => $user->tenant_id]);

        $this->signIn($user);

        $this->post('/settings/business-hours', [
            'branch_id' => $branch1->id,
            'hours' => [
                [
                    'day_of_week' => 'monday',
                    'is_closed' => false,
                    'open_time' => '09:00',
                    'close_time' => '17:00',
                ],
            ],
        ]);

        $this->post('/settings/business-hours', [
            'branch_id' => $branch2->id,
            'hours' => [
                [
                    'day_of_week' => 'monday',
                    'is_closed' => false,
                    'open_time' => '10:00',
                    'close_time' => '18:00',
                ],
            ],
        ]);

        $this->assertDatabaseHas('business_hours', [
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch1->id,
            'open_time' => '09:00',
        ]);

        $this->assertDatabaseHas('business_hours', [
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch2->id,
            'open_time' => '10:00',
        ]);

        $this->assertDatabaseMissing('business_hours', [
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch1->id,
            'open_time' => '10:00',
        ]);
    }

    public function test_business_hours_are_tenant_scoped(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $owner->tenant_id)->first();

        $otherTenant = Tenant::factory()->create();
        $otherBranch = Branch::factory()->create(['tenant_id' => $otherTenant->id]);
        $otherUser = User::factory()->create([
            'tenant_id' => $otherTenant->id,
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->signIn($owner);
        $this->post('/settings/business-hours', [
            'branch_id' => $branch->id,
            'hours' => [
                [
                    'day_of_week' => 'monday',
                    'is_closed' => false,
                    'open_time' => '09:00',
                    'close_time' => '17:00',
                ],
            ],
        ]);

        $otherUser->update(['branch_id' => $otherBranch->id]);
        $this->signIn($otherUser);

        $response = $this->get('/settings/business-hours');
        $response->assertOk();
        $response->assertDontSee('09:00');
    }
}
