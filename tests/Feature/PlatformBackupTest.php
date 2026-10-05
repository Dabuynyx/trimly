<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PlatformBackup;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BackupService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlatformBackupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    protected function signInAsRoot(): User
    {
        $root = User::query()->updateOrCreate(
            ['email' => 'backup-root@trimly.test'],
            [
                'name' => 'Backup Root Admin',
                'password' => Hash::make('RootBackup!2026'),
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

    public function test_tests_are_isolated_to_in_memory_sqlite_and_fake_storage(): void
    {
        $this->assertEquals('sqlite', config('database.default'));
        $this->assertEquals('sqlite', DB::connection()->getDriverName());
        $this->assertEquals(':memory:', config('database.connections.sqlite.database'));
        $this->assertStringContainsString('framework/testing/disks/local', Storage::disk('local')->path(''));
    }

    public function test_guest_cannot_access_backups(): void
    {
        $response = $this->get('/trimly-root/backups');
        $response->assertRedirect('/workspace/login');
    }

    public function test_tenant_user_cannot_access_backups(): void
    {
        $this->signInAsTenantManager();

        $response = $this->get('/trimly-root/backups');
        $response->assertForbidden();
    }

    public function test_root_user_can_view_backups_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/backups');
        $response->assertOk();
        $response->assertSee('Backups &amp; Recovery', false);
        $response->assertSee('System Backup Status');
        $response->assertSee('Create Backup Now');
    }

    public function test_root_can_create_backup_on_demand(): void
    {
        $this->seed(DatabaseSeeder::class);
        $root = $this->signInAsRoot();

        $response = $this->post('/trimly-root/backups');
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $backup = PlatformBackup::query()->latest()->first();
        $this->assertNotNull($backup);
        $this->assertEquals('completed', $backup->status);
        $this->assertEquals($root->id, $backup->created_by);
        $this->assertNotEmpty($backup->checksum_sha256);
        $this->assertTrue($backup->existsInStorage());
        $this->assertTrue($backup->verifyChecksum());

        // Verify audit log
        $audit = AuditLog::query()->where('event', 'backup_created')->first();
        $this->assertNotNull($audit);
        $this->assertEquals('platform_administration', $audit->category);
        $this->assertEquals('info', $audit->severity);
        $this->assertEquals($backup->filename, $audit->metadata['filename']);
    }

    public function test_root_can_download_backup(): void
    {
        $this->seed(DatabaseSeeder::class);
        $root = $this->signInAsRoot();

        /** @var BackupService $service */
        $service = app(BackupService::class);
        $backup = $service->createBackup('database_dump', $root);

        $response = $this->get("/trimly-root/backups/{$backup->id}/download");
        $response->assertOk();
        $response->assertHeader('content-disposition');

        // Verify audit log
        $audit = AuditLog::query()->where('event', 'backup_downloaded')->first();
        $this->assertNotNull($audit);
        $this->assertEquals('security_events', $audit->category);
        $this->assertEquals('warning', $audit->severity);
    }

    public function test_root_can_delete_backup(): void
    {
        $this->seed(DatabaseSeeder::class);
        $root = $this->signInAsRoot();

        /** @var BackupService $service */
        $service = app(BackupService::class);
        $backup = $service->createBackup('database_dump', $root);
        $filePath = $backup->file_path;

        $this->assertTrue(Storage::disk('local')->exists($filePath));

        $response = $this->delete("/trimly-root/backups/{$backup->id}");
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('platform_backups', ['id' => $backup->id]);
        $this->assertFalse(Storage::disk('local')->exists($filePath));

        // Verify audit log
        $audit = AuditLog::query()->where('event', 'backup_deleted')->first();
        $this->assertNotNull($audit);
        $this->assertEquals('platform_administration', $audit->category);
        $this->assertEquals('warning', $audit->severity);
    }

    public function test_restore_fails_with_invalid_confirmation_phrase(): void
    {
        $this->seed(DatabaseSeeder::class);
        $root = $this->signInAsRoot();

        /** @var BackupService $service */
        $service = app(BackupService::class);
        $backup = $service->createBackup('database_dump', $root);

        $response = $this->post("/trimly-root/backups/{$backup->id}/restore", [
            'current_password' => 'RootBackup!2026',
            'confirmation_phrase' => 'WRONG-PHRASE',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('restore_error');
    }

    public function test_restore_fails_with_invalid_password(): void
    {
        $this->seed(DatabaseSeeder::class);
        $root = $this->signInAsRoot();

        /** @var BackupService $service */
        $service = app(BackupService::class);
        $backup = $service->createBackup('database_dump', $root);

        $response = $this->post("/trimly-root/backups/{$backup->id}/restore", [
            'current_password' => 'InvalidPassword123',
            'confirmation_phrase' => 'RESTORE-DATABASE',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('restore_error');

        // Verify security audit log for failed attempt
        $audit = AuditLog::query()->where('event', 'backup_restore_failed')->first();
        $this->assertNotNull($audit);
        $this->assertEquals('critical', $audit->severity);
    }

    public function test_restore_is_strictly_prohibited_in_test_environment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $root = $this->signInAsRoot();

        /** @var BackupService $service */
        $service = app(BackupService::class);
        $backup = $service->createBackup('database_dump', $root);

        $response = $this->post("/trimly-root/backups/{$backup->id}/restore", [
            'current_password' => 'RootBackup!2026',
            'confirmation_phrase' => 'RESTORE-DATABASE',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('restore_error');

        // Verify audit log
        $audit = AuditLog::query()->where('event', 'backup_restore_failed')->latest()->first();
        $this->assertNotNull($audit);
        $this->assertEquals('critical', $audit->severity);
        $this->assertEquals('test_environment_rejected', $audit->metadata['reason']);
    }

    public function test_restore_controller_success_response_with_mocked_service(): void
    {
        $this->seed(DatabaseSeeder::class);
        $root = $this->signInAsRoot();

        $backup = PlatformBackup::create([
            'filename' => 'mock_backup.sql.gz',
            'disk' => 'local',
            'file_path' => 'backups/mock_backup.sql.gz',
            'type' => 'database_dump',
            'driver' => 'pgsql',
            'size_bytes' => 1024,
            'status' => 'completed',
            'checksum_sha256' => 'mock_checksum',
            'metadata' => ['database_name' => 'trimly'],
            'created_by' => $root->id,
        ]);

        $mockService = $this->mock(BackupService::class);
        $mockService->shouldReceive('restoreBackup')
            ->once()
            ->andReturn([
                'success' => true,
                'message' => "Database successfully restored from '{$backup->filename}'. Safety snapshot #99 was created.",
                'safety_backup_id' => 99,
            ]);

        $response = $this->post("/trimly-root/backups/{$backup->id}/restore", [
            'current_password' => 'RootBackup!2026',
            'confirmation_phrase' => 'RESTORE-DATABASE',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
    }

    public function test_root_can_update_backup_settings(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAsRoot();

        $response = $this->post('/trimly-root/backups/settings', [
            'frequency' => 'weekly',
            'schedule_time' => '04:30',
            'retention_days' => 45,
            'max_count' => 15,
            'auto_prune' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('weekly', root_setting('backup_schedule_frequency'));
        $this->assertEquals('04:30', root_setting('backup_schedule_time'));
        $this->assertEquals(45, (int) root_setting('backup_retention_days'));
        $this->assertEquals(15, (int) root_setting('backup_max_count'));
        $this->assertTrue((bool) root_setting('backup_auto_prune'));

        // Verify audit log
        $audit = AuditLog::query()->where('event', 'backup_settings_updated')->first();
        $this->assertNotNull($audit);
        $this->assertEquals('settings_and_configuration', $audit->category);
    }

    public function test_restore_fails_when_checksum_is_tampered(): void
    {
        $this->seed(DatabaseSeeder::class);
        $root = $this->signInAsRoot();

        /** @var BackupService $service */
        $service = app(BackupService::class);
        $backup = $service->createBackup('database_dump', $root);

        // Tamper with file
        $fullPath = Storage::disk('local')->path($backup->file_path);
        file_put_contents($fullPath, 'tampered-payload');

        $this->assertFalse($backup->verifyChecksum());

        $response = $this->post("/trimly-root/backups/{$backup->id}/restore", [
            'current_password' => 'RootBackup!2026',
            'confirmation_phrase' => 'RESTORE-DATABASE',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('restore_error');

        $audit = AuditLog::query()->where('event', 'backup_restore_failed')->first();
        $this->assertNotNull($audit);
        $this->assertEquals('checksum_mismatch', $audit->metadata['reason']);
    }

    public function test_artisan_backup_run_command(): void
    {
        $this->artisan('backup:run')
            ->expectsOutputToContain('Backup created successfully')
            ->assertExitCode(0);

        $this->assertDatabaseHas('platform_backups', [
            'status' => 'completed',
            'type' => 'database_dump',
        ]);
    }

    public function test_artisan_backup_prune_removes_oldest_when_exceeding_max_count(): void
    {
        set_root_setting('backup_retention_days', 30);
        set_root_setting('backup_max_count', 2);

        $service = app(BackupService::class);
        $b1 = $service->createBackup('database_dump');
        $b2 = $service->createBackup('database_dump');
        $b3 = $service->createBackup('database_dump');

        $this->artisan('backup:prune')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('platform_backups', ['id' => $b1->id]);
        $this->assertDatabaseHas('platform_backups', ['id' => $b2->id]);
        $this->assertDatabaseHas('platform_backups', ['id' => $b3->id]);
    }

    public function test_backup_metadata_and_ui_never_expose_secrets(): void
    {
        $this->seed(DatabaseSeeder::class);
        $root = $this->signInAsRoot();

        $service = app(BackupService::class);
        $backup = $service->createBackup('database_dump', $root);

        // Metadata check
        $metadataJson = json_encode($backup->metadata);
        $this->assertStringNotContainsString('password', strtolower($metadataJson));
        $this->assertStringNotContainsString('secret', strtolower($metadataJson));
        $this->assertStringNotContainsString('trimly_app', $metadataJson);

        // UI view check
        $response = $this->get('/trimly-root/backups');
        $response->assertOk();
        $response->assertDontSee($root->password);
        $response->assertDontSee('vault_secret');
    }

    public function test_backup_restore_data_integrity_end_to_end_in_disposable_environment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $root = $this->signInAsRoot();

        $tenant = Tenant::query()->firstOrFail();
        $originalTenantName = $tenant->name;

        $newService = Service::create([
            'tenant_id' => $tenant->id,
            'name' => 'Signature Precision Beard Trim',
            'duration_minutes' => 30,
            'price_cents' => 3500,
            'status' => 'active',
        ]);

        $service = app(BackupService::class);
        $backup = $service->createBackup('database_dump', $root);

        // 1. Verify archive exists, is valid gzip, and checksum is verified
        $this->assertTrue($backup->existsInStorage());
        $this->assertGreaterThan(0, $backup->size_bytes);
        $this->assertTrue($backup->verifyChecksum());

        $archivePath = Storage::disk('local')->path($backup->file_path);
        $gz = gzopen($archivePath, 'rb');
        $this->assertNotFalse($gz);
        $uncompressedContent = '';
        while (! gzeof($gz)) {
            $uncompressedContent .= gzread($gz, 4096);
        }
        gzclose($gz);
        $this->assertNotEmpty($uncompressedContent);
        $this->assertStringContainsString('Signature Precision Beard Trim', $uncompressedContent);

        // 2. Mutate the database
        $tenant->update(['name' => 'MUTATED TENANT NAME FOR TEST']);
        $newService->delete();

        User::create([
            'name' => 'Intruder Rogue User',
            'email' => 'rogue@unauthorized.test',
            'password' => Hash::make('fake'),
            'role' => 'staff',
            'is_active' => true,
            'tenant_id' => $tenant->id,
        ]);

        $this->assertEquals('MUTATED TENANT NAME FOR TEST', Tenant::find($tenant->id)->name);
        $this->assertNull(Service::find($newService->id));
        $this->assertNotNull(User::where('email', 'rogue@unauthorized.test')->first());

        // 3. Restore the backup using the restore engine
        $service->restoreArchiveToDatabase($archivePath, 'sqlite');

        // 4. Verify exact data restoration and match
        $restoredTenant = Tenant::find($tenant->id);
        $this->assertNotNull($restoredTenant);
        $this->assertEquals($originalTenantName, $restoredTenant->name);

        $restoredService = Service::find($newService->id);
        $this->assertNotNull($restoredService);
        $this->assertEquals('Signature Precision Beard Trim', $restoredService->name);
        $this->assertEquals(3500, $restoredService->price_cents);

        $this->assertNull(User::where('email', 'rogue@unauthorized.test')->first());
    }

    public function test_pre_restore_safety_snapshot_generation_and_metadata(): void
    {
        $this->seed(DatabaseSeeder::class);
        $root = $this->signInAsRoot();

        $service = app(BackupService::class);
        $safetySnapshot = $service->createBackup(
            'safety_snapshot',
            $root,
            'Pre-restore test safety snapshot'
        );

        $this->assertNotNull($safetySnapshot);
        $this->assertEquals('safety_snapshot', $safetySnapshot->type);
        $this->assertEquals('completed', $safetySnapshot->status);
        $this->assertEquals('Pre-restore test safety snapshot', $safetySnapshot->metadata['notes'] ?? null);
        $this->assertTrue($safetySnapshot->existsInStorage());
        $this->assertTrue($safetySnapshot->verifyChecksum());
    }
}
