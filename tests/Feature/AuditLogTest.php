<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuditLogTest extends TestCase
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

    public function test_audit_log_is_viewable_by_manager(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->get('/audit');

        $response->assertOk();
        $response->assertViewIs('audit.index');
    }

    public function test_audit_log_is_scoped_to_tenant(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $otherTenant = Tenant::factory()->create();
        AuditLog::factory()->create([
            'tenant_id' => $otherTenant->id,
            'event' => 'other_tenant_event',
            'metadata' => null,
        ]);

        $this->signIn($owner);

        $response = $this->get('/audit');

        $response->assertOk();
        $response->assertDontSee('other_tenant_event');
    }

    public function test_actions_are_logged(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        AuditLog::create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'event' => 'branch.created',
            'auditable_type' => Branch::class,
            'auditable_id' => 1,
            'metadata' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
        ]);

        AuditLog::create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'event' => 'staff.created',
            'auditable_type' => User::class,
            'auditable_id' => 2,
            'metadata' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
        ]);

        $response = $this->get('/audit');

        $response->assertOk();
        $response->assertSee('Branch.created');
        $response->assertSee('Staff.created');
    }
}
