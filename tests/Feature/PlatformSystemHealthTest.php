<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SystemHealthService;
use Database\Seeders\DatabaseSeeder;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlatformSystemHealthTest extends TestCase
{
    use RefreshDatabase;

    protected function signInAsRoot(): User
    {
        $root = User::query()->updateOrCreate(
            ['email' => 'health-root@trimly.test'],
            [
                'name' => 'Root Administrator',
                'password' => Hash::make('Root!2026'),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]
        );

        $this->actingAs($root);

        return $root;
    }

    protected function signInAsTenantUser(): User
    {
        $tenant = Tenant::factory()->create([
            'status' => 'active',
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        $this->actingAs($user);

        return $user;
    }

    public function test_root_can_access_system_health(): void
    {
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/health');

        $response->assertOk();
        $response->assertViewIs('platform.health.index');
        $response->assertSee('System Health');
        $response->assertSee('Component Diagnostics');
        $response->assertSee('Application & Runtime', false);
        $response->assertSee('Database & PostgreSQL', false);
        $response->assertSee('Storage & Disk', false);
        $response->assertSee('Queue & Workers', false);
        $response->assertSee('Refresh Health Checks');
    }

    public function test_tenant_user_cannot_access_system_health(): void
    {
        $this->signInAsTenantUser();

        $this->get('/trimly-root/health')->assertStatus(403);
        $this->post('/trimly-root/health/refresh')->assertStatus(403);
    }

    public function test_unauthenticated_user_redirected_to_login(): void
    {
        $this->get('/trimly-root/health')->assertRedirect('/workspace/login');
        $this->post('/trimly-root/health/refresh')->assertRedirect('/workspace/login');
    }

    public function test_sidebar_contains_system_health_under_monitor(): void
    {
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/health');

        $response->assertOk();
        $response->assertSee('MONITOR');
        $response->assertSee('System Health');
        $response->assertSee(route('platform.health.index'));
    }

    public function test_database_health_check_works(): void
    {
        $service = app(SystemHealthService::class);
        $dbCheck = $service->checkDatabase();

        $this->assertTrue($dbCheck['connected']);
        $this->assertEquals(SystemHealthService::STATUS_HEALTHY, $dbCheck['status']);
        $this->assertNotNull($dbCheck['driver']);
        $this->assertNotNull($dbCheck['latency_ms']);
        $this->assertNotNull($dbCheck['last_successful_check']);
    }

    public function test_application_health_check_works(): void
    {
        $service = app(SystemHealthService::class);
        $appCheck = $service->checkApplication();

        $this->assertEquals(PHP_VERSION, $appCheck['php_version']);
        $this->assertEquals(app()->version(), $appCheck['laravel_version']);
        $this->assertEquals(app()->environment(), $appCheck['environment']);
        $this->assertNotNull($appCheck['maintenance_mode']);
        $this->assertContains($appCheck['status'], [
            SystemHealthService::STATUS_HEALTHY,
            SystemHealthService::STATUS_WARNING,
        ]);
    }

    public function test_storage_and_queue_checks_behave_correctly(): void
    {
        $service = app(SystemHealthService::class);

        $storageCheck = $service->checkStorage();
        $this->assertTrue($storageCheck['writable']);
        $this->assertEquals(SystemHealthService::STATUS_HEALTHY, $storageCheck['status']);
        $this->assertNotNull($storageCheck['default_disk']);

        $queueCheck = $service->checkQueue();
        $this->assertEquals(SystemHealthService::STATUS_HEALTHY, $queueCheck['status']);
        $this->assertEquals(0, $queueCheck['failed_jobs']);
        $this->assertEquals(0, $queueCheck['pending_jobs']);
    }

    public function test_unavailable_components_are_handled_safely(): void
    {
        $service = new class extends SystemHealthService {
            public function checkDatabase(): array
            {
                return [
                    'name' => 'Database',
                    'status' => self::STATUS_CRITICAL,
                    'connected' => false,
                    'connection_name' => 'pgsql',
                    'driver' => 'pgsql',
                    'database_name' => 'trimly_test',
                    'latency_ms' => null,
                    'is_postgres' => true,
                    'postgres_details' => null,
                    'last_successful_check' => 'Never',
                    'diagnostic' => 'Database connection failed: Connection refused (127.0.0.1:5432)',
                ];
            }
        };

        $result = $service->checkAll();

        $this->assertEquals(SystemHealthService::STATUS_CRITICAL, $result['status']);
        $this->assertEquals(SystemHealthService::STATUS_CRITICAL, $result['summary']['database']['status']);
        $this->assertFalse($result['components']['database']['connected']);

        // Test dashboard view renders without crashing even with a critical component
        $this->signInAsRoot();
        $this->app->instance(SystemHealthService::class, $service);

        $response = $this->get('/trimly-root/health');
        $response->assertOk();
        $response->assertSee('CRITICAL');
        $response->assertSee('Connection refused');
    }

    public function test_refresh_action_re_runs_checks_and_redirects(): void
    {
        $this->signInAsRoot();

        $response = $this->post('/trimly-root/health/refresh');

        $response->assertRedirect('/trimly-root/health');
        $response->assertSessionHas('success');
    }

    public function test_refresh_action_supports_json_response(): void
    {
        $this->signInAsRoot();

        $response = $this->postJson('/trimly-root/health/refresh');

        $response->assertOk();
        $response->assertJsonStructure([
            'message',
            'health' => [
                'status',
                'timestamp',
                'summary' => [
                    'system_status',
                    'database',
                    'storage',
                    'queue',
                    'errors',
                ],
                'components' => [
                    'application',
                    'database',
                    'storage',
                    'cache',
                    'queue',
                    'schedule',
                ],
            ],
        ]);
    }

    public function test_empty_and_error_states_work_correctly(): void
    {
        $this->signInAsRoot();

        // 1. Verify populated or clean state on actual log
        $response = $this->get('/trimly-root/health');
        $response->assertOk();

        // 2. Verify empty state when there are no errors
        $cleanService = new class extends SystemHealthService {
            public function getRecentErrors(int $limit = 10): array
            {
                return [];
            }
        };
        $this->app->instance(SystemHealthService::class, $cleanService);

        $cleanResponse = $this->get('/trimly-root/health');
        $cleanResponse->assertOk();
        $cleanResponse->assertSee('No Application Errors Found');

        // 3. Insert a failed job into failed_jobs table and verify error state
        $this->app->forgetInstance(SystemHealthService::class);

        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode([
                'displayName' => 'App\\Jobs\\SendAppointmentReminder',
                'data' => ['commandName' => 'App\\Jobs\\SendAppointmentReminder'],
            ]),
            'exception' => "ConnectionException: SMTP connection timeout at line 42\n#0 /vendor/laravel/...",
            'failed_at' => now(),
        ]);

        $service = app(SystemHealthService::class);
        $queueCheck = $service->checkQueue();
        $this->assertEquals(1, $queueCheck['failed_jobs']);
        $this->assertEquals(SystemHealthService::STATUS_WARNING, $queueCheck['status']);

        // Verify the failed job displays on dashboard
        $responseWithErrors = $this->get('/trimly-root/health');
        $responseWithErrors->assertOk();
        $responseWithErrors->assertSee('SendAppointmentReminder');
        $responseWithErrors->assertSee('SMTP connection timeout');
    }

    public function test_sensitive_information_is_not_exposed(): void
    {
        $service = app(SystemHealthService::class);

        $sensitive = 'SQLSTATE[08006] password=superSecretPassword!123 host=postgres.internal key="sk-1234567890abcdef"';
        $sanitized = $service->sanitizeMessage($sensitive);

        $this->assertStringNotContainsString('superSecretPassword!123', $sanitized);
        $this->assertStringContainsString('password=********', $sanitized);
        $this->assertStringNotContainsString('sk-1234567890abcdef', $sanitized);

        $this->signInAsRoot();
        $response = $this->get('/trimly-root/health');

        $response->assertOk();
        $content = $response->getContent();

        // Ensure sensitive secrets are not displayed
        $this->assertStringNotContainsString(config('app.key'), $content);
        $this->assertStringNotContainsString('DB_PASSWORD', $content);
    }

    public function test_database_latency_probe_executes_real_query(): void
    {
        $service = app(SystemHealthService::class);
        $dbCheck = $service->checkDatabase();

        $this->assertTrue($dbCheck['connected']);
        $this->assertNotNull($dbCheck['latency_ms']);
        $this->assertIsFloat($dbCheck['latency_ms']);
        $this->assertGreaterThanOrEqual(0, $dbCheck['latency_ms']);
    }

    public function test_scheduled_tasks_discovered_in_http_lifecycle(): void
    {
        $service = app(SystemHealthService::class);
        $scheduleCheck = $service->checkScheduledTasks();

        $this->assertGreaterThanOrEqual(1, $scheduleCheck['configured_tasks_count']);
        $this->assertNotEmpty($scheduleCheck['tasks']);

        $commands = array_column($scheduleCheck['tasks'], 'command');
        $this->assertTrue(
            collect($commands)->contains(fn ($cmd) => str_contains($cmd, 'schedule:heartbeat')),
            'Scheduled tasks must include schedule:heartbeat'
        );
    }

    public function test_scheduler_heartbeat_detection(): void
    {
        $service = app(SystemHealthService::class);

        // In testing environment with no heartbeat recorded
        \Illuminate\Support\Facades\Cache::forget('system_health:scheduler_last_heartbeat');
        $checkStandby = $service->checkScheduledTasks();
        $this->assertFalse($checkStandby['heartbeat']['active']);
        $this->assertStringContainsString('Standby', $checkStandby['heartbeat']['status_text']);

        // Now record heartbeat
        SystemHealthService::recordSchedulerHeartbeat();
        $checkActive = $service->checkScheduledTasks();
        $this->assertTrue($checkActive['heartbeat']['active']);
        $this->assertStringContainsString('Active', $checkActive['heartbeat']['status_text']);
        $this->assertNotNull($checkActive['heartbeat']['last_seen']);
    }

    public function test_queue_worker_heartbeat_detection(): void
    {
        config(['queue.default' => 'database']);
        $service = app(SystemHealthService::class);

        \Illuminate\Support\Facades\Cache::forget('system_health:worker_last_heartbeat');
        $checkIdle = $service->checkQueue();
        $this->assertFalse($checkIdle['worker']['active']);
        $this->assertStringContainsString('Standby', $checkIdle['worker']['status_text']);

        SystemHealthService::recordWorkerHeartbeat();
        $checkActive = $service->checkQueue();
        $this->assertTrue($checkActive['worker']['active']);
        $this->assertStringContainsString('Active', $checkActive['worker']['status_text']);
        $this->assertNotNull($checkActive['worker']['last_seen']);
    }

    public function test_storage_probe_and_footprint_measurement(): void
    {
        $service = app(SystemHealthService::class);
        $storageCheck = $service->checkStorage();

        $this->assertTrue($storageCheck['writable']);
        $this->assertEquals(SystemHealthService::STATUS_HEALTHY, $storageCheck['status']);
        $this->assertArrayHasKey('app_storage_bytes', $storageCheck);
        $this->assertArrayHasKey('app_storage_formatted', $storageCheck);
        $this->assertArrayHasKey('disk_usage_percentage', $storageCheck);
        $this->assertArrayHasKey('host_volume_free_formatted', $storageCheck);
    }

    public function test_log_error_isolation_and_pii_redaction(): void
    {
        $service = app(SystemHealthService::class);

        // Test PII and query tuple redactions
        $rawMessageWithPii = 'Error processing user customer.john+doe@gmail.com with phone +1 (555) 234-5678 and SQL: insert into "users" ("email", "name") values (\'john@example.com\', \'John Doe\') at /var/folders/2c/8_y231sn/T/scratch_test.php:50';
        $sanitized = $service->sanitizeMessage($rawMessageWithPii);

        $this->assertStringNotContainsString('customer.john+doe@gmail.com', $sanitized);
        $this->assertStringContainsString('[email redacted]', $sanitized);
        $this->assertStringNotContainsString('+1 (555) 234-5678', $sanitized);
        $this->assertStringContainsString('[phone redacted]', $sanitized);
        $this->assertStringNotContainsString('\'john@example.com\', \'John Doe\'', $sanitized);
        $this->assertStringContainsString('values (...)', $sanitized);
        $this->assertStringNotContainsString('/var/folders/2c/8_y231sn/T/', $sanitized);
        $this->assertStringContainsString('[system_temp_path]', $sanitized);
    }

    public function test_overall_status_harmonization_with_errors_component(): void
    {
        $service = app(SystemHealthService::class);
        $all = $service->checkAll();

        $this->assertArrayHasKey('errors', $all['components']);
        $this->assertArrayHasKey('errors', $all['summary']);
        $this->assertContains($all['status'], [
            SystemHealthService::STATUS_HEALTHY,
            SystemHealthService::STATUS_WARNING,
            SystemHealthService::STATUS_CRITICAL,
        ]);
    }

    public function test_recent_activity_deterministic_order(): void
    {
        $tenant = Tenant::factory()->create();
        $user = $this->signInAsRoot();

        AuditLog::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'event' => 'test.action.1',
            'created_at' => now()->subMinute(),
        ]);

        AuditLog::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'event' => 'test.action.2',
            'created_at' => now(),
        ]);

        $service = app(SystemHealthService::class);
        $activity = $service->getRecentActivity(10);

        $this->assertNotEmpty($activity);
        $this->assertEquals('test.action.2', $activity[0]['event']);
    }
}
