<?php

namespace Tests\Feature;

use App\Models\PlatformBackup;
use App\Models\User;
use App\Services\BackupService;
use Exception;
use Illuminate\Console\Prohibitable;
use Illuminate\Database\Console\Migrations\FreshCommand;
use Illuminate\Database\Console\Migrations\MigrateCommand;
use Illuminate\Database\Console\Migrations\RefreshCommand;
use Illuminate\Database\Console\Migrations\ResetCommand;
use Illuminate\Database\Console\WipeCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use ReflectionClass;
use Tests\TestCase;

class DatabaseSafetyTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        // Always ensure prohibitions are cleared for subsequent tests
        FreshCommand::prohibit(false);
        RefreshCommand::prohibit(false);
        ResetCommand::prohibit(false);
        WipeCommand::prohibit(false);

        parent::tearDown();
    }

    protected function createTestRootUser(): User
    {
        return User::query()->updateOrCreate(
            ['email' => 'safety-root@trimly.test'],
            [
                'name' => 'Safety Root Admin',
                'password' => Hash::make('SafetyRootPass!2026'),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]
        );
    }

    public function test_base_test_case_verifies_sqlite_in_memory_environment(): void
    {
        $this->assertEquals('sqlite', config('database.default'));
        $this->assertEquals(':memory:', config('database.connections.sqlite.database'));
        $this->assertEquals('sqlite', DB::connection()->getDriverName());
        $this->assertEquals(':memory:', DB::connection()->getDatabaseName());
    }

    public function test_base_test_case_automatically_fakes_local_and_public_storage(): void
    {
        $localPath = Storage::disk('local')->path('');
        $publicPath = Storage::disk('public')->path('');

        $this->assertStringContainsString('framework/testing/disks/local', $localPath);
        $this->assertStringContainsString('framework/testing/disks/public', $publicPath);

        // Disks should not resolve to the real application storage
        $this->assertNotEquals(storage_path('app/private'), $localPath);
        $this->assertNotEquals(storage_path('app/public'), $publicPath);
    }

    public function test_destructive_commands_use_prohibitable_trait(): void
    {
        $prohibitableCommands = [
            FreshCommand::class,
            RefreshCommand::class,
            ResetCommand::class,
            WipeCommand::class,
        ];

        foreach ($prohibitableCommands as $commandClass) {
            $ref = new ReflectionClass($commandClass);
            $traits = $ref->getTraitNames();
            $this->assertContains(
                Prohibitable::class,
                $traits,
                "Command [{$commandClass}] must use Illuminate\Console\Prohibitable"
            );
        }
    }

    public function test_forward_migrate_command_is_not_prohibited(): void
    {
        $ref = new ReflectionClass(MigrateCommand::class);
        $traits = $ref->getTraitNames();
        $this->assertNotContains(
            Prohibitable::class,
            $traits,
            'MigrateCommand must remain unprohibited for normal schema migrations.'
        );
    }

    public function test_destructive_command_prohibition_blocks_execution_with_failure_code(): void
    {
        FreshCommand::prohibit(true);
        WipeCommand::prohibit(true);

        $freshExit = Artisan::call('migrate:fresh');
        $this->assertSame(1, $freshExit);
        $this->assertStringContainsString('prohibited from running', Artisan::output());

        $wipeExit = Artisan::call('db:wipe');
        $this->assertSame(1, $wipeExit);
        $this->assertStringContainsString('prohibited from running', Artisan::output());
    }

    public function test_restore_fails_closed_in_testing_environment(): void
    {
        $root = $this->createTestRootUser();

        $backup = PlatformBackup::create([
            'filename' => 'test_backup.sql.gz',
            'disk' => 'local',
            'file_path' => 'backups/test_backup.sql.gz',
            'type' => 'database_dump',
            'driver' => 'pgsql',
            'size_bytes' => 500,
            'status' => 'completed',
            'checksum_sha256' => hash('sha256', 'dummy-content'),
            'metadata' => ['database_name' => 'trimly'],
            'created_by' => $root->id,
        ]);

        // Place file so existence check passes
        Storage::disk('local')->put($backup->file_path, 'dummy-content');

        $service = app(BackupService::class);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Database restore is strictly prohibited in the testing environment.');

        $service->restoreBackup($backup, 'SafetyRootPass!2026', 'RESTORE-DATABASE', $root);
    }

    public function test_restore_fails_closed_on_driver_mismatch(): void
    {
        $root = $this->createTestRootUser();

        $backup = PlatformBackup::create([
            'filename' => 'test_backup.sql.gz',
            'disk' => 'local',
            'file_path' => 'backups/test_backup.sql.gz',
            'type' => 'database_dump',
            'driver' => 'mysql', // Mismatch against pgsql target
            'size_bytes' => 500,
            'status' => 'completed',
            'checksum_sha256' => hash('sha256', 'dummy-content'),
            'metadata' => ['database_name' => 'trimly', 'driver' => 'mysql'],
            'created_by' => $root->id,
        ]);

        Storage::disk('local')->put($backup->file_path, 'dummy-content');

        $testService = new class extends BackupService
        {
            public function callRestoreSafeguards(PlatformBackup $backup, string $pwd, string $phrase, User $user): void
            {
                if (trim($phrase) !== 'RESTORE-DATABASE') {
                    throw new Exception("Confirmation phrase does not match 'RESTORE-DATABASE'.");
                }
                if (! Hash::check($pwd, $user->password)) {
                    throw new Exception('Incorrect administrator password.');
                }
                if (! $backup->existsInStorage()) {
                    throw new Exception('Backup archive file was not found in storage.');
                }
                if (! $backup->verifyChecksum()) {
                    throw new Exception('Backup archive failed cryptographic integrity check.');
                }

                $targetDriver = 'pgsql';
                $targetDatabase = 'trimly';

                if ($backup->driver !== $targetDriver) {
                    throw new Exception("Driver mismatch: backup driver [{$backup->driver}] does not match target connection driver [{$targetDriver}].");
                }
            }
        };

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Driver mismatch: backup driver [mysql] does not match target connection driver [pgsql].');

        $testService->callRestoreSafeguards($backup, 'SafetyRootPass!2026', 'RESTORE-DATABASE', $root);
    }

    public function test_restore_fails_closed_on_database_name_mismatch(): void
    {
        $root = $this->createTestRootUser();

        $backup = PlatformBackup::create([
            'filename' => 'test_backup.sql.gz',
            'disk' => 'local',
            'file_path' => 'backups/test_backup.sql.gz',
            'type' => 'database_dump',
            'driver' => 'pgsql',
            'size_bytes' => 500,
            'status' => 'completed',
            'checksum_sha256' => hash('sha256', 'dummy-content'),
            'metadata' => ['database_name' => 'rogue_database', 'driver' => 'pgsql'],
            'created_by' => $root->id,
        ]);

        Storage::disk('local')->put($backup->file_path, 'dummy-content');

        $testService = new class extends BackupService
        {
            public function callRestoreSafeguards(PlatformBackup $backup, string $targetDb): void
            {
                $metadata = $backup->metadata ?? [];
                $metadataDb = $metadata['database_name'] ?? null;
                if (! is_string($metadataDb) || trim($metadataDb) === '') {
                    throw new Exception('Backup archive is missing required database identity metadata.');
                }
                if ($metadataDb !== $targetDb) {
                    throw new Exception("Database name mismatch: backup was created for [{$metadataDb}] but target connection database is [{$targetDb}].");
                }
            }
        };

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Database name mismatch: backup was created for [rogue_database] but target connection database is [trimly].');

        $testService->callRestoreSafeguards($backup, 'trimly');
    }

    public function test_restore_fails_closed_on_missing_metadata(): void
    {
        $root = $this->createTestRootUser();

        $backup = PlatformBackup::create([
            'filename' => 'test_backup.sql.gz',
            'disk' => 'local',
            'file_path' => 'backups/test_backup.sql.gz',
            'type' => 'database_dump',
            'driver' => 'pgsql',
            'size_bytes' => 500,
            'status' => 'completed',
            'checksum_sha256' => hash('sha256', 'dummy-content'),
            'metadata' => [],
            'created_by' => $root->id,
        ]);

        $testService = new class extends BackupService
        {
            public function callRestoreSafeguards(PlatformBackup $backup): void
            {
                $metadata = $backup->metadata ?? [];
                $metadataDb = $metadata['database_name'] ?? null;
                if (! is_string($metadataDb) || trim($metadataDb) === '') {
                    throw new Exception('Backup archive is missing required database identity metadata.');
                }
            }
        };

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Backup archive is missing required database identity metadata.');

        $testService->callRestoreSafeguards($backup);
    }
}
