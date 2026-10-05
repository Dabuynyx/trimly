<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformSecurityCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function signInAsRoot(): User
    {
        $root = User::query()->updateOrCreate(
            ['email' => 'security-root@trimly.test'],
            [
                'name' => 'Security Root',
                'password' => Hash::make('Root!2026'),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]
        );

        $this->actingAs($root);

        return $root;
    }

    protected function signInAsTenantManager(): User
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->actingAs($manager);

        return $manager;
    }

    public function test_root_can_access_security_center(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->signInAsRoot();

        $this->get('/trimly-root/security')->assertOk();
    }

    public function test_tenant_user_cannot_access_security_center(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->actingAs($manager);

        $this->get('/trimly-root/security')->assertStatus(403);
    }

    public function test_unauthenticated_user_redirected_to_login(): void
    {
        $this->get('/trimly-root/security')->assertRedirect('/workspace/login');
    }

    public function test_root_can_access_security_live_endpoint(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->signInAsRoot();

        $response = $this->getJson('/trimly-root/security/live');
        $response->assertOk();
        $response->assertJsonStructure(['events']);
    }

    public function test_auth_login_failures_are_logged_and_displayed(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/workspace/login', [
            'email' => 'root@trimly.com',
            'password' => 'wrong-password',
        ]);

        $user = User::query()->where('email', 'root@trimly.com')->firstOrFail();
        $this->actingAs($user);

        $response = $this->get('/trimly-root/security');
        $response->assertOk();
        $response->assertSee('Auth Login Failed');
        $response->assertDontSee('wrong-password');
    }

    public function test_failed_login_is_logged_without_password(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/workspace/login', [
            'email' => 'root@trimly.com',
            'password' => 'wrong-password',
        ]);

        $log = AuditLog::query()->where('event', 'auth_login_failed')->latest()->first();
        $this->assertNotNull($log);
        $this->assertSame('high', $log->severity);
        $this->assertSame('authentication', $log->category);
        $this->assertArrayNotHasKey('password', $log->metadata ?? []);
        $this->assertArrayNotHasKey('password_hash', $log->metadata ?? []);
    }

    public function test_tenant_user_cannot_access_security_live_endpoint(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->actingAs($manager);

        $this->getJson('/trimly-root/security/live')->assertForbidden();
    }

    public function test_security_center_summary_cards_show_real_counts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->createSecurityEvents();

        $this->signInAsRoot();

        $response = $this->get('/trimly-root/security');
        $response->assertOk();
        $response->assertSee('Security Events');
        $response->assertSee('Failed Logins');
        $response->assertSee('Successful Logins');
        $response->assertSee('Active Alerts');
        $response->assertSee('Suspicious Activity');

        $response->assertSee('6');
    }

    public function test_security_events_table_displays_real_events(): void
    {
        $this->seed(DatabaseSeeder::class);

        $root = $this->signInAsRoot();
        $this->createSecurityEvents($root);

        $response = $this->get('/trimly-root/security');
        $response->assertOk();
        $response->assertSee('Auth Login Failed');
        $response->assertSee('User Logged In');
        $response->assertSee('User Logged Out');
        $response->assertSee('Client Suspended');
        $response->assertSee('Client Deactivated');
        $response->assertSee('Root Password Updated');
        $response->assertSee('127.0.0.1');
        $response->assertSee('Trimly Demo Tenant');
        $response->assertSee('Security Root');
    }

    public function test_filter_by_event(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->createSecurityEvents();

        $this->signInAsRoot();

        $response = $this->get('/trimly-root/security?event=auth_login_failed');
        $response->assertOk();
        $response->assertSee('Auth Login Failed');
        $response->assertDontSee('Client Suspended');
    }

    public function test_filter_by_severity(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->createSecurityEvents();

        $this->signInAsRoot();

        $response = $this->get('/trimly-root/security?severity=critical');
        $response->assertOk();
        $response->assertSee('Client Suspended');
        $response->assertDontSee('Auth Login Failed');
        $response->assertDontSee('User Logged In');
    }

    public function test_filter_by_user(): void
    {
        $this->seed(DatabaseSeeder::class);

        $root = $this->signInAsRoot();
        $this->createSecurityEvents($root);

        $response = $this->get('/trimly-root/security?user_id=' . $root->id);
        $response->assertOk();
        $response->assertSee('Root Password Updated');
        $response->assertDontSee('Client Suspended');
    }

    public function test_filter_by_tenant(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->createSecurityEvents();

        $this->signInAsRoot();

        $tenant = Tenant::where('slug', 'trimly-demo')->firstOrFail();

        $response = $this->get('/trimly-root/security?tenant_id=' . $tenant->id);
        $response->assertOk();
        $response->assertSee('Trimly Demo Tenant');
    }

    public function test_filter_by_ip(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->createSecurityEvents();

        $this->signInAsRoot();

        $response = $this->get('/trimly-root/security?ip=127.0.0.1');
        $response->assertOk();
        $response->assertSee('127.0.0.1');
    }

    public function test_search_across_fields(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->createSecurityEvents();

        $this->signInAsRoot();

        $response = $this->get('/trimly-root/security?search=auth_login_failed');
        $response->assertOk();
        $response->assertSee('Auth Login Failed');
        $response->assertDontSee('Client Suspended');
    }

    public function test_empty_state(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/security');
        $response->assertOk();
        $response->assertSee('No security events');
    }

    public function test_event_detail_shows_traceability(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->createSecurityEvents();

        $this->signInAsRoot();

        $log = AuditLog::where('event', 'auth_login_failed')->firstOrFail();

        $response = $this->get('/trimly-root/security/' . $log->id);
        $response->assertOk();
        $response->assertSee('Event Traceability');
        $response->assertSee('Auth Login Failed');
        $response->assertSee('127.0.0.1');
        $response->assertSee('No authenticated user');
    }

    public function test_metadata_redacts_sensitive_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->signInAsRoot();

        $log = AuditLog::create([
            'event' => 'security_test_event',
            'category' => 'security_events',
            'severity' => 'high',
            'metadata' => [
                'password_hash' => 'should-not-appear',
                'password' => 'should-not-appear',
                'token' => 'should-not-appear',
                'safe_field' => 'visible-value',
            ],
            'ip_address' => '127.0.0.1',
        ]);

        $response = $this->get('/trimly-root/security/' . $log->id);
        $response->assertOk();
        $response->assertSee('visible-value');
        $response->assertDontSee('should-not-appear');
        $response->assertDontSee('password_hash');
    }

    private function createSecurityEvents(?User $rootUser = null): void
    {
        $tenant = Tenant::where('slug', 'trimly-demo')->firstOrFail();
        $rootUser = $rootUser ?: User::where('role', 'root')->first();

        AuditLog::create([
            'tenant_id' => $tenant->id,
            'event' => 'auth_login_failed',
            'category' => 'authentication',
            'severity' => 'high',
            'metadata' => ['email' => 'nobody@trimly.test', 'reason' => 'Invalid credentials'],
            'ip_address' => '127.0.0.1',
        ]);

        AuditLog::create([
            'tenant_id' => $tenant->id,
            'event' => 'user_logged_in',
            'category' => 'authentication',
            'severity' => 'info',
            'metadata' => ['role' => 'manager'],
            'ip_address' => '127.0.0.1',
        ]);

        AuditLog::create([
            'tenant_id' => $tenant->id,
            'event' => 'user_logged_out',
            'category' => 'authentication',
            'severity' => 'info',
            'metadata' => [],
            'ip_address' => '127.0.0.1',
        ]);

        AuditLog::create([
            'tenant_id' => $tenant->id,
            'event' => 'client_suspended',
            'category' => 'client_management',
            'severity' => 'critical',
            'metadata' => ['status' => 'suspended'],
            'ip_address' => '127.0.0.1',
        ]);

        AuditLog::create([
            'tenant_id' => $tenant->id,
            'event' => 'client_deactivated',
            'category' => 'client_management',
            'severity' => 'high',
            'metadata' => ['status' => 'inactive'],
            'ip_address' => '127.0.0.1',
        ]);

        AuditLog::create([
            'user_id' => $rootUser?->id,
            'event' => 'root_password_updated',
            'category' => 'platform_administration',
            'severity' => 'warning',
            'metadata' => [],
            'ip_address' => '127.0.0.1',
        ]);
    }
}
