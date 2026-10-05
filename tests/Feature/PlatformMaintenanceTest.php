<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\RootSetting;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use App\Services\MaintenanceModeService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class PlatformMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RootSetting::query()->updateOrCreate(
            ['key' => 'general_maintenance_mode'],
            ['value' => false]
        );
    }

    protected function createRootUser(): User
    {
        return User::query()->updateOrCreate(
            ['email' => 'root-tester@trimly.test'],
            [
                'name' => 'Root Tester',
                'password' => bcrypt('Root!Password2026'),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]
        );
    }

    protected function createTenantManagerAndStaff(): array
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::where('slug', 'trimly-demo')->first();
        $manager = User::where('email', 'demo@trimly.test')->first();

        $staff = User::create([
            'name' => 'Demo Staff',
            'email' => 'staff@trimly.test',
            'password' => bcrypt('Staff!Password2026'),
            'role' => 'staff',
            'is_active' => true,
            'tenant_id' => $tenant->id,
            'branch_id' => $manager->branch_id,
        ]);

        return [$tenant, $manager, $staff];
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/trimly-root/maintenance');
        $response->assertRedirect('/workspace/login');

        $enableResponse = $this->post('/trimly-root/maintenance/enable');
        $enableResponse->assertRedirect('/workspace/login');

        $disableResponse = $this->post('/trimly-root/maintenance/disable');
        $disableResponse->assertRedirect('/workspace/login');

        $cancelResponse = $this->post('/trimly-root/maintenance/cancel');
        $cancelResponse->assertRedirect('/workspace/login');

        $extendResponse = $this->post('/trimly-root/maintenance/extend');
        $extendResponse->assertRedirect('/workspace/login');
    }

    public function test_tenant_manager_receives_403_forbidden(): void
    {
        [, $manager] = $this->createTenantManagerAndStaff();
        $this->actingAs($manager);

        $this->get('/trimly-root/maintenance')->assertForbidden();
        $this->post('/trimly-root/maintenance/enable')->assertForbidden();
        $this->post('/trimly-root/maintenance/disable')->assertForbidden();
        $this->post('/trimly-root/maintenance/cancel')->assertForbidden();
        $this->post('/trimly-root/maintenance/extend')->assertForbidden();
    }

    public function test_tenant_staff_receives_403_forbidden(): void
    {
        [, , $staff] = $this->createTenantManagerAndStaff();
        $this->actingAs($staff);

        $this->get('/trimly-root/maintenance')->assertForbidden();
        $this->post('/trimly-root/maintenance/enable')->assertForbidden();
        $this->post('/trimly-root/maintenance/disable')->assertForbidden();
        $this->post('/trimly-root/maintenance/cancel')->assertForbidden();
        $this->post('/trimly-root/maintenance/extend')->assertForbidden();
    }

    public function test_root_admin_can_access_maintenance_center_when_operational(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $response = $this->get('/trimly-root/maintenance');
        $response->assertOk();
        $response->assertSee('Maintenance Control Center');
        $response->assertSee('All Systems Operational');
        $response->assertSee('Schedule or Enable Maintenance');
    }

    public function test_root_admin_can_enable_maintenance_mode_immediately(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $this->assertFalse((bool) root_setting('general_maintenance_mode', false));

        $response = $this->post('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'immediate',
            'reason' => 'Emergency fix',
            'description' => 'Fixing security patch',
        ]);
        $response->assertRedirect('/trimly-root/maintenance');
        $response->assertSessionHas('success');

        $this->assertTrue((bool) root_setting('general_maintenance_mode', false));
        $this->assertSame('Emergency fix', root_setting('maintenance_reason'));

        $log = AuditLog::query()->where('event', 'maintenance_enabled')->latest()->first();
        $this->assertNotNull($log);
        $this->assertSame($root->id, $log->user_id);
        $this->assertSame('platform_administration', $log->category);
        $this->assertSame('warning', $log->severity);
        $this->assertSame('Emergency fix', $log->metadata['reason']);
        $this->assertSame('Fixing security patch', $log->metadata['description']);
    }

    public function test_root_admin_can_disable_maintenance_mode_immediately(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $this->post('/trimly-root/maintenance/enable', [
            'reason' => 'Deployment',
        ]);

        $this->assertTrue((bool) root_setting('general_maintenance_mode', false));

        $response = $this->post('/trimly-root/maintenance/disable');
        $response->assertRedirect('/trimly-root/maintenance');
        $response->assertSessionHas('success');

        $this->assertFalse((bool) root_setting('general_maintenance_mode', false));

        $log = AuditLog::query()->where('event', 'maintenance_disabled')->latest()->first();
        $this->assertNotNull($log);
        $this->assertSame($root->id, $log->user_id);
        $this->assertSame('platform_administration', $log->category);
        $this->assertSame(true, $log->metadata['previous_state']);
        $this->assertSame(false, $log->metadata['new_state']);
        $this->assertNotNull($log->metadata['duration_human']);
    }

    public function test_scheduled_start_does_not_activate_early_and_workspaces_remain_online(): void
    {
        [$tenant, $manager] = $this->createTenantManagerAndStaff();
        $root = $this->createRootUser();
        $this->actingAs($root);

        $futureStart = Carbon::now()->addHours(2);
        $futureEnd = Carbon::now()->addHours(4);

        $response = $this->post('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'scheduled',
            'reason' => 'Database migration',
            'description' => 'Upgrading customer indexes',
            'window_start' => $futureStart->toDateTimeString(),
            'window_end' => $futureEnd->toDateTimeString(),
            'auto_end' => '1',
        ]);

        $response->assertRedirect('/trimly-root/maintenance');
        $response->assertSessionHas('success');

        // Canonical state MUST remain false
        $this->assertFalse((bool) root_setting('general_maintenance_mode', false));
        $this->assertSame($futureStart->toIso8601String(), root_setting('maintenance_scheduled_start'));
        $this->assertSame('1', root_setting('maintenance_auto_end'));

        // Check view reflects scheduled pending
        $centerResponse = $this->get('/trimly-root/maintenance');
        $centerResponse->assertOk();
        $centerResponse->assertSee('Scheduled Pending');
        $centerResponse->assertSee('Database migration');
        $centerResponse->assertSee('Cancel Schedule');

        // Check audit log
        $log = AuditLog::query()->where('event', 'maintenance_scheduled')->latest()->first();
        $this->assertNotNull($log);
        $this->assertSame('Database migration', $log->metadata['reason']);

        // Tenant manager accesses workspace -> MUST BE 200 OK!
        $this->actingAs($manager);
        $this->get('/dashboard')->assertOk();
    }

    public function test_scheduled_maintenance_activates_when_due(): void
    {
        [$tenant, $manager] = $this->createTenantManagerAndStaff();
        $root = $this->createRootUser();
        $this->actingAs($root);

        // Schedule maintenance 1 minute in the future
        $futureStart = Carbon::now()->addMinute();

        $this->post('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'scheduled',
            'reason' => 'Major update',
            'window_start' => $futureStart->toDateTimeString(),
        ]);

        $this->assertFalse((bool) root_setting('general_maintenance_mode', false));

        // Advance time past the scheduled start
        Carbon::setTestNow($futureStart->copy()->addSeconds(10));

        // Run artisan command
        Artisan::call('maintenance:check-schedule');

        // Maintenance MUST NOW BE ACTIVE!
        $this->assertTrue((bool) root_setting('general_maintenance_mode', false));
        $this->assertNull(root_setting('maintenance_scheduled_start'));

        // Audit log recorded
        $log = AuditLog::query()->where('event', 'maintenance_activated')->latest()->first();
        $this->assertNotNull($log);
        $this->assertSame('scheduled_task', $log->metadata['source']);

        // Tenant manager accesses workspace -> MUST BE 503!
        $this->actingAs($manager);
        $this->get('/dashboard')->assertStatus(503);

        Carbon::setTestNow(); // Reset time
    }

    public function test_scheduled_end_automatically_disables_maintenance_when_due(): void
    {
        [$tenant, $manager] = $this->createTenantManagerAndStaff();
        $root = $this->createRootUser();
        $this->actingAs($root);

        $now = Carbon::now();
        $autoEndTime = $now->copy()->addHours(1);

        // Enable immediately with auto-end enabled
        $this->post('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'immediate',
            'reason' => 'Infrastructure work',
            'window_end' => $autoEndTime->toDateTimeString(),
            'auto_end' => '1',
        ]);

        $this->assertTrue((bool) root_setting('general_maintenance_mode', false));
        $this->assertSame('1', root_setting('maintenance_auto_end'));

        // Advance time before end: still active
        Carbon::setTestNow($now->copy()->addMinutes(30));
        Artisan::call('maintenance:check-schedule');
        $this->assertTrue((bool) root_setting('general_maintenance_mode', false));

        // Advance time past the auto-end time
        Carbon::setTestNow($autoEndTime->copy()->addSecond());
        Artisan::call('maintenance:check-schedule');

        // MUST NOW BE AUTOMATICALLY DISABLED!
        $this->assertFalse((bool) root_setting('general_maintenance_mode', false));

        // Audit log created with source: scheduled_task
        $log = AuditLog::query()->where('event', 'maintenance_disabled')->latest()->first();
        $this->assertNotNull($log);
        $this->assertSame('scheduled_task', $log->metadata['source']);
        $this->assertSame('Infrastructure work', $log->metadata['reason']);

        // Tenant workspace is online again!
        $this->actingAs($manager);
        $this->get('/dashboard')->assertOk();

        Carbon::setTestNow(); // Reset time
    }

    public function test_root_can_cancel_scheduled_maintenance(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $futureStart = Carbon::now()->addHours(5);

        $this->post('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'scheduled',
            'reason' => 'Security incident',
            'window_start' => $futureStart->toDateTimeString(),
        ]);

        $this->assertNotNull(root_setting('maintenance_scheduled_start'));

        $response = $this->post('/trimly-root/maintenance/cancel');
        $response->assertRedirect('/trimly-root/maintenance');
        $response->assertSessionHas('success');

        $this->assertNull(root_setting('maintenance_scheduled_start'));
        $this->assertFalse((bool) root_setting('general_maintenance_mode', false));

        $log = AuditLog::query()->where('event', 'maintenance_cancelled')->latest()->first();
        $this->assertNotNull($log);
        $this->assertSame('Security incident', $log->metadata['reason']);
    }

    public function test_root_can_extend_active_maintenance_window(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $this->post('/trimly-root/maintenance/enable', [
            'reason' => 'Database migration',
            'window_end' => Carbon::now()->addHour()->toDateTimeString(),
            'auto_end' => '0',
        ]);

        $newEnd = Carbon::now()->addHours(3);

        $response = $this->post('/trimly-root/maintenance/extend', [
            'new_window_end' => $newEnd->toDateTimeString(),
            'auto_end' => '1',
        ]);

        $response->assertRedirect('/trimly-root/maintenance');
        $response->assertSessionHas('success');

        $this->assertSame($newEnd->toIso8601String(), root_setting('maintenance_scheduled_end'));
        $this->assertSame('1', root_setting('maintenance_auto_end'));

        $log = AuditLog::query()->where('event', 'maintenance_schedule_extended')->latest()->first();
        $this->assertNotNull($log);
        $this->assertSame($newEnd->toIso8601String(), $log->metadata['new_end']);
        $this->assertTrue($log->metadata['auto_end']);
    }

    public function test_scheduler_execution_is_idempotent_and_creates_no_duplicate_audits(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        // Run scheduler when nothing is pending
        Artisan::call('maintenance:check-schedule');
        Artisan::call('maintenance:check-schedule');
        $this->assertSame(0, AuditLog::query()->whereIn('event', ['maintenance_activated', 'maintenance_disabled'])->count());

        // Now activate maintenance and run scheduler repeatedly
        $this->post('/trimly-root/maintenance/enable', ['reason' => 'Routine Maintenance']);
        $initialAudits = AuditLog::query()->count();

        Artisan::call('maintenance:check-schedule');
        Artisan::call('maintenance:check-schedule');
        Artisan::call('maintenance:check-schedule');

        // Count should not have changed
        $this->assertSame($initialAudits, AuditLog::query()->count());
    }

    public function test_settings_reflects_scheduled_vs_active_state(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        // 1. When inactive and not scheduled:
        $settingsView = $this->get('/trimly-root/settings');
        $settingsView->assertOk();
        $settingsView->assertSee('Operational (OFF)');

        // 2. When scheduled for future:
        $futureStart = Carbon::now()->addHours(3);
        $this->post('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'scheduled',
            'reason' => 'Nightly Migration',
            'window_start' => $futureStart->toDateTimeString(),
        ]);

        $settingsView = $this->get('/trimly-root/settings');
        $settingsView->assertOk();
        $settingsView->assertSee('Pending scheduled maintenance:');
        $settingsView->assertSee('Scheduled');

        // 3. When activated:
        $this->post('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'immediate',
            'reason' => 'Immediate activation',
        ]);

        $settingsView = $this->get('/trimly-root/settings');
        $settingsView->assertOk();
        $settingsView->assertSee('Active Now');
    }

    public function test_maintenance_mode_does_not_mutate_tenant_or_user_status(): void
    {
        [$tenant, $manager] = $this->createTenantManagerAndStaff();
        $root = $this->createRootUser();

        $originalTenantStatus = $tenant->status;
        $originalTenantActive = $tenant->is_active;
        $originalUserActive = $manager->is_active;

        $this->actingAs($root);
        $this->post('/trimly-root/maintenance/enable');

        $tenant->refresh();
        $manager->refresh();

        $this->assertSame($originalTenantStatus, $tenant->status);
        $this->assertSame($originalTenantActive, $tenant->is_active);
        $this->assertSame($originalUserActive, $manager->is_active);

        $this->post('/trimly-root/maintenance/disable');

        $tenant->refresh();
        $manager->refresh();

        $this->assertSame($originalTenantStatus, $tenant->status);
        $this->assertSame($originalTenantActive, $tenant->is_active);
        $this->assertSame($originalUserActive, $manager->is_active);
    }

    public function test_audit_logs_contain_no_secrets(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $this->post('/trimly-root/maintenance/enable', ['reason' => 'Check secrets']);
        $this->post('/trimly-root/maintenance/disable');

        $logs = AuditLog::query()
            ->whereIn('event', ['maintenance_enabled', 'maintenance_disabled'])
            ->get();

        foreach ($logs as $log) {
            $metadataStr = json_encode($log->metadata);
            $this->assertStringNotContainsString('password', strtolower($metadataStr));
            $this->assertStringNotContainsString('vault_secret', strtolower($metadataStr));
            $this->assertStringNotContainsString('token', strtolower($metadataStr));
        }
    }

    public function test_live_maintenance_endpoint_returns_accurate_state_and_timers(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        // Initially inactive
        $response = $this->getJson('/trimly-root/maintenance/live');
        $response->assertOk();
        $response->assertJson([
            'is_active' => false,
            'is_scheduled' => false,
            'state_badge' => 'Operational',
        ]);
        $response->assertJsonStructure([
            'is_active',
            'is_scheduled',
            'state_badge',
            'server_time',
            'active_details',
            'scheduled_details',
            'history',
        ]);

        // Enable maintenance with auto-end
        $futureEnd = Carbon::now()->addHour();
        $this->postJson('/trimly-root/maintenance/enable', [
            'reason' => 'Live endpoint verification',
            'auto_end' => true,
            'window_end' => $futureEnd->format('Y-m-d\TH:i'),
        ])->assertOk()->assertJson(['success' => true]);

        $responseActive = $this->getJson('/trimly-root/maintenance/live');
        $responseActive->assertOk();
        $responseActive->assertJson([
            'is_active' => true,
            'state_badge' => 'Active',
        ]);
        $this->assertNotNull($responseActive->json('elapsed_seconds'));
        $this->assertNotNull($responseActive->json('seconds_until_end'));

        // Disable maintenance via JSON
        $this->postJson('/trimly-root/maintenance/disable')->assertOk()->assertJson(['success' => true]);

        // Schedule maintenance
        $futureStart = Carbon::now()->addHours(2);
        $this->postJson('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'scheduled',
            'window_start' => $futureStart->format('Y-m-d\TH:i'),
            'reason' => 'Live schedule verification',
        ])->assertOk()->assertJson(['success' => true]);

        $responseScheduled = $this->getJson('/trimly-root/maintenance/live');
        $responseScheduled->assertOk();
        $responseScheduled->assertJson([
            'is_active' => false,
            'is_scheduled' => true,
            'state_badge' => 'Scheduled',
        ]);
        $this->assertGreaterThan(0, $responseScheduled->json('seconds_until_start'));

        // Cancel schedule via JSON
        $this->postJson('/trimly-root/maintenance/cancel')->assertOk()->assertJson(['success' => true]);
    }

    public function test_platform_live_status_beacon_and_tenant_check(): void
    {
        [$tenant, $manager] = $this->createTenantManagerAndStaff();
        $root = $this->createRootUser();

        // 1. Root accesses platform beacon
        $this->actingAs($root);
        $resBeacon = $this->getJson('/trimly-root/live-status');
        $resBeacon->assertOk();
        $resBeacon->assertJsonStructure([
            'server_time',
            'maintenance_mode',
            'is_scheduled',
            'kpis' => [
                'total_clients',
                'active_clients',
                'inactive_clients',
                'total_branches',
                'total_owners',
            ],
        ]);

        // 2. Tenant manager checks /maintenance-check while inactive
        $this->actingAs($manager);
        $resCheck = $this->getJson('/maintenance-check');
        $resCheck->assertOk();
        $resCheck->assertJson(['maintenance_mode' => false]);

        // 3. Root activates maintenance
        $this->actingAs($root);
        $this->postJson('/trimly-root/maintenance/enable')->assertOk();

        // 4. Tenant manager checks /maintenance-check while active
        $this->actingAs($manager);
        $resCheckActive = $this->getJson('/maintenance-check');
        $resCheckActive->assertOk();
        $resCheckActive->assertJson(['maintenance_mode' => true]);
    }

    public function test_schedule_mode_requires_future_start_date(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        // Missing window_start
        $response = $this->postJson('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'scheduled',
            'reason' => 'Should fail without date',
        ]);
        $response->assertStatus(422);
        $this->assertFalse((bool) root_setting('general_maintenance_mode', false));

        // Past window_start
        $pastDate = Carbon::now()->subHours(2);
        $responsePast = $this->postJson('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'scheduled',
            'reason' => 'Should fail with past date',
            'window_start' => $pastDate->toDateTimeString(),
        ]);
        $responsePast->assertStatus(422);
        $this->assertFalse((bool) root_setting('general_maintenance_mode', false));
    }

    public function test_quick_enable_from_banner_activates_maintenance_immediately(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $response = $this->postJson('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'immediate',
            'reason' => 'Emergency Maintenance',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'state' => 'active',
        ]);

        $this->assertTrue((bool) root_setting('general_maintenance_mode', false));
        $this->assertSame('Emergency Maintenance', root_setting('maintenance_reason'));
    }

    public function test_live_endpoint_provides_authoritative_iso_timestamps(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $futureStart = Carbon::now()->addHours(3);
        $futureEnd = Carbon::now()->addHours(5);

        $this->postJson('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'scheduled',
            'reason' => 'Timestamp audit',
            'window_start' => $futureStart->toDateTimeString(),
            'window_end' => $futureEnd->toDateTimeString(),
        ])->assertOk();

        $liveRes = $this->getJson('/trimly-root/maintenance/live');
        $liveRes->assertOk();
        $this->assertNotNull($liveRes->json('server_time'));
        $this->assertNotNull($liveRes->json('scheduled_details.scheduled_start_iso'));
        $this->assertNotNull($liveRes->json('scheduled_details.scheduled_end_iso'));
    }

    public function test_format_duration_formats_precise_human_readable_strings(): void
    {
        $this->assertSame('0 seconds', MaintenanceModeService::formatDuration(0));
        $this->assertSame('1 second', MaintenanceModeService::formatDuration(1));
        $this->assertSame('45 seconds', MaintenanceModeService::formatDuration(45));
        $this->assertSame('1m 00s', MaintenanceModeService::formatDuration(60));
        $this->assertSame('1m 05s', MaintenanceModeService::formatDuration(65));
        $this->assertSame('12m 34s', MaintenanceModeService::formatDuration(754));
        $this->assertSame('1h 00m 00s', MaintenanceModeService::formatDuration(3600));
        $this->assertSame('2h 05m 30s', MaintenanceModeService::formatDuration(7530));
        $this->assertSame('1 day', MaintenanceModeService::formatDuration(86400));
        $this->assertSame('1 day, 2 hours', MaintenanceModeService::formatDuration(86400 + 7200));
        $this->assertSame('3 days, 1 hour', MaintenanceModeService::formatDuration(86400 * 3 + 3600));
    }

    public function test_maintenance_elapsed_time_and_completed_session_duration_preservation(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $service = app(MaintenanceModeService::class);

        // Start maintenance at known time
        $startTime = Carbon::now()->subMinutes(15)->subSeconds(30);
        Carbon::setTestNow($startTime);

        $enableRes = $this->postJson('/trimly-root/maintenance/enable', [
            'schedule_mode' => 'immediate',
            'reason' => 'Elapsed Time Test',
        ]);
        $enableRes->assertOk();
        $this->assertNotNull($enableRes->json('started_at_iso'));
        $this->assertSame($startTime->toIso8601String(), $enableRes->json('started_at_iso'));

        // Advance time by 15 minutes and 30 seconds
        $advanceTime = $startTime->copy()->addMinutes(15)->addSeconds(30);
        Carbon::setTestNow($advanceTime);

        // Check active details elapsed seconds and formatted human string
        $activeDetails = $service->getActiveDetails();
        $this->assertSame(930, $activeDetails['elapsed_seconds']);
        $this->assertSame('15m 30s', $activeDetails['elapsed_human']);

        // Check live endpoint output
        $liveRes = $this->getJson('/trimly-root/maintenance/live');
        $liveRes->assertOk();
        $this->assertSame(930, $liveRes->json('elapsed_seconds'));
        $this->assertSame('15m 30s', $liveRes->json('active_details.elapsed_human'));

        // Disable maintenance and verify completed duration is accurately captured
        $disableRes = $this->postJson('/trimly-root/maintenance/disable');
        $disableRes->assertOk();

        $lastCompleted = $service->getLastCompletedDetails();
        $this->assertNotNull($lastCompleted);
        $this->assertSame('15m 30s', $lastCompleted['duration_human']);
        $this->assertSame('Elapsed Time Test', $lastCompleted['reason']);

        // Check live endpoint reflects completed session
        $liveAfter = $this->getJson('/trimly-root/maintenance/live');
        $liveAfter->assertOk();
        $this->assertSame('operational', $liveAfter->json('state'));
        $this->assertSame('15m 30s', $liveAfter->json('last_completed.duration_human'));

        Carbon::setTestNow(); // reset
    }
}


