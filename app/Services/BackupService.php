<?php

namespace App\Services;

use App\Models\PlatformBackup;
use App\Models\User;
use App\Traits\Auditable;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BackupService
{
    use Auditable;

    public const STATUS_HEALTHY = 'HEALTHY';

    public const STATUS_WARNING = 'WARNING';

    public const STATUS_CRITICAL = 'CRITICAL';

    protected string $disk = 'local';

    protected string $backupFolder = 'backups';

    public function __construct(
        protected ?MaintenanceModeService $maintenanceService = null
    ) {
        $this->maintenanceService = $maintenanceService ?? app(MaintenanceModeService::class);
    }

    /**
     * Create an on-demand or automated backup.
     */
    public function createBackup(string $type = 'database_dump', ?User $user = null, ?string $notes = null): PlatformBackup
    {
        $startedAt = microtime(true);
        $timestamp = Carbon::now()->format('Ymd_His');
        $uniqueId = substr(bin2hex(random_bytes(4)), 0, 8);
        $filename = "trimly_backup_{$timestamp}_{$uniqueId}.sql.gz";
        $filePath = "{$this->backupFolder}/{$filename}";

        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver", 'pgsql');
        $database = config("database.connections.{$connection}.database", 'trimly');

        // Ensure backup directory exists in storage
        if (! Storage::disk($this->disk)->exists($this->backupFolder)) {
            Storage::disk($this->disk)->makeDirectory($this->backupFolder);
        }

        $fullStoragePath = Storage::disk($this->disk)->path($filePath);

        try {
            $tablesCount = 0;

            if ($driver === 'pgsql') {
                $tablesCount = $this->dumpPostgres($fullStoragePath);
            } elseif ($driver === 'sqlite') {
                $tablesCount = $this->dumpSqlite($fullStoragePath);
            } else {
                $tablesCount = $this->dumpGenericPdo($fullStoragePath);
            }

            if (! file_exists($fullStoragePath) || filesize($fullStoragePath) === 0) {
                throw new Exception('Backup file generation failed or produced an empty archive.');
            }

            $sizeBytes = filesize($fullStoragePath);
            $checksum = hash_file('sha256', $fullStoragePath);
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            $backup = PlatformBackup::create([
                'filename' => $filename,
                'disk' => $this->disk,
                'file_path' => $filePath,
                'type' => $type,
                'driver' => $driver,
                'size_bytes' => $sizeBytes,
                'status' => 'completed',
                'checksum_sha256' => $checksum,
                'metadata' => [
                    'database_name' => $database,
                    'driver' => $driver,
                    'app_name' => config('app.name'),
                    'compression' => 'gzip',
                    'tables_count' => $tablesCount,
                    'duration_ms' => $durationMs,
                    'triggered_by' => $user ? "{$user->name} ({$user->email})" : 'system_scheduler',
                    'notes' => $notes,
                ],
                'created_by' => $user?->id,
            ]);

            $this->logAudit('backup_created', $backup, [
                'backup_id' => $backup->id,
                'filename' => $backup->filename,
                'type' => $type,
                'size_bytes' => $sizeBytes,
                'checksum' => substr($checksum, 0, 12).'...',
                'duration_ms' => $durationMs,
            ], 'platform_administration', 'info');

            // Automatically prune older backups if retention limit reached
            if ((bool) root_setting('backup_auto_prune', true)) {
                $this->pruneOldBackups();
            }

            return $backup;
        } catch (Throwable $e) {
            // Clean up partial file if created
            if (file_exists($fullStoragePath)) {
                @unlink($fullStoragePath);
            }

            $this->logAudit('backup_creation_failed', null, [
                'type' => $type,
                'error' => $e->getMessage(),
                'driver' => $driver,
            ], 'system_events', 'critical');

            throw $e;
        }
    }

    /**
     * Restore database from backup with strong safeguards.
     *
     * @return array{success: bool, message: string, safety_backup_id: int|null}
     */
    public function restoreBackup(PlatformBackup $backup, string $currentPassword, string $confirmationPhrase, User $user): array
    {
        // Safeguard 1: Exact confirmation phrase check
        if (trim($confirmationPhrase) !== 'RESTORE-DATABASE') {
            throw new Exception("Confirmation phrase does not match 'RESTORE-DATABASE'.");
        }

        // Safeguard 2: Password verification
        if (! Hash::check($currentPassword, $user->password)) {
            $this->logAudit('backup_restore_failed', $backup, [
                'reason' => 'invalid_password',
                'backup_id' => $backup->id,
            ], 'security_events', 'critical');

            throw new Exception('Incorrect administrator password.');
        }

        // Safeguard 3: Check backup existence in storage
        if (! $backup->existsInStorage()) {
            throw new Exception('Backup archive file was not found in storage.');
        }

        // Safeguard 4: Integrity checksum check
        if (! $backup->verifyChecksum()) {
            $this->logAudit('backup_restore_failed', $backup, [
                'reason' => 'checksum_mismatch',
                'backup_id' => $backup->id,
            ], 'security_events', 'critical');

            throw new Exception('Backup archive failed cryptographic integrity check (SHA-256 mismatch). The file may be corrupted.');
        }

        // Safeguard 5: Fail-closed target identity and compatibility verification
        if (app()->environment('testing')) {
            $this->logAudit('backup_restore_failed', $backup, [
                'reason' => 'test_environment_rejected',
                'backup_id' => $backup->id,
            ], 'security_events', 'critical');

            throw new Exception('Database restore is strictly prohibited in the testing environment.');
        }

        $targetConnection = config('database.default');
        if (! is_string($targetConnection) || trim($targetConnection) === '') {
            $this->logAudit('backup_restore_failed', $backup, [
                'reason' => 'ambiguous_target_connection',
                'backup_id' => $backup->id,
            ], 'security_events', 'critical');

            throw new Exception('Target database connection is ambiguous or unconfigured.');
        }

        $targetDriver = config("database.connections.{$targetConnection}.driver");
        $targetDatabase = config("database.connections.{$targetConnection}.database");

        if (! is_string($targetDriver) || trim($targetDriver) === '' || ! is_string($targetDatabase) || trim($targetDatabase) === '') {
            $this->logAudit('backup_restore_failed', $backup, [
                'reason' => 'incomplete_connection_config',
                'backup_id' => $backup->id,
            ], 'security_events', 'critical');

            throw new Exception('Target database configuration is incomplete; missing driver or database name.');
        }

        if ($targetDriver === 'sqlite' || $targetDatabase === ':memory:' || str_contains(strtolower($targetDatabase), ':memory:')) {
            $this->logAudit('backup_restore_failed', $backup, [
                'reason' => 'in_memory_or_sqlite_target_rejected',
                'backup_id' => $backup->id,
                'target_driver' => $targetDriver,
                'target_database' => $targetDatabase,
            ], 'security_events', 'critical');

            throw new Exception('Database restore is prohibited against SQLite or in-memory targets.');
        }

        if ($backup->driver !== $targetDriver) {
            $this->logAudit('backup_restore_failed', $backup, [
                'reason' => 'driver_mismatch',
                'backup_id' => $backup->id,
                'backup_driver' => $backup->driver,
                'target_driver' => $targetDriver,
            ], 'security_events', 'critical');

            throw new Exception("Driver mismatch: backup driver [{$backup->driver}] does not match target connection driver [{$targetDriver}].");
        }

        $metadata = $backup->metadata ?? [];
        $metadataDriver = $metadata['driver'] ?? $backup->driver;
        if ($metadataDriver !== $targetDriver) {
            $this->logAudit('backup_restore_failed', $backup, [
                'reason' => 'metadata_driver_mismatch',
                'backup_id' => $backup->id,
                'metadata_driver' => $metadataDriver,
                'target_driver' => $targetDriver,
            ], 'security_events', 'critical');

            throw new Exception("Backup metadata driver [{$metadataDriver}] does not match target connection driver [{$targetDriver}].");
        }

        $metadataDb = $metadata['database_name'] ?? null;
        if (! is_string($metadataDb) || trim($metadataDb) === '') {
            $this->logAudit('backup_restore_failed', $backup, [
                'reason' => 'missing_metadata_database_name',
                'backup_id' => $backup->id,
            ], 'security_events', 'critical');

            throw new Exception('Backup archive is missing required database identity metadata.');
        }

        if ($metadataDb !== $targetDatabase) {
            $this->logAudit('backup_restore_failed', $backup, [
                'reason' => 'database_name_mismatch',
                'backup_id' => $backup->id,
                'backup_database' => $metadataDb,
                'target_database' => $targetDatabase,
            ], 'security_events', 'critical');

            throw new Exception("Database name mismatch: backup was created for [{$metadataDb}] but target connection database is [{$targetDatabase}].");
        }

        if (isset($metadata['app_name']) && is_string($metadata['app_name']) && $metadata['app_name'] !== config('app.name')) {
            $this->logAudit('backup_restore_failed', $backup, [
                'reason' => 'app_name_mismatch',
                'backup_id' => $backup->id,
                'backup_app' => $metadata['app_name'],
                'current_app' => config('app.name'),
            ], 'security_events', 'critical');

            throw new Exception("Application identity mismatch: backup created for application [{$metadata['app_name']}] does not match current application [".config('app.name').'].');
        }

        if ($targetDriver === 'pgsql') {
            try {
                $liveDbName = DB::connection($targetConnection)->selectOne('SELECT current_database() AS db')?->db;
            } catch (Throwable $e) {
                $this->logAudit('backup_restore_failed', $backup, [
                    'reason' => 'live_database_query_failed',
                    'backup_id' => $backup->id,
                    'error' => $e->getMessage(),
                ], 'security_events', 'critical');

                throw new Exception('Failed to query live target database identity: '.$e->getMessage());
            }

            if (! is_string($liveDbName) || $liveDbName !== $targetDatabase) {
                $this->logAudit('backup_restore_failed', $backup, [
                    'reason' => 'live_database_identity_mismatch',
                    'backup_id' => $backup->id,
                    'live_database' => $liveDbName,
                    'target_database' => $targetDatabase,
                ], 'security_events', 'critical');

                throw new Exception("Live database identity verification failed: active database [{$liveDbName}] does not match configured target [{$targetDatabase}].");
            }
        }

        // Safeguard 6: Automatic Pre-Restore Safety Snapshot of current state
        $safetyBackup = $this->createBackup(
            'safety_snapshot',
            $user,
            "Automatic safety snapshot generated before restoring backup #{$backup->id} ({$backup->filename})"
        );

        $wasMaintenanceActive = $this->maintenanceService->isActive();

        // Safeguard 7: Temporary platform freeze/maintenance lock to prevent race conditions
        if (! $wasMaintenanceActive) {
            try {
                $this->maintenanceService->enable(
                    'Platform Database Restore in progress',
                    'Database restore operation is running. Access will be restored momentarily.',
                    'Emergency fix',
                    null,
                    false
                );
            } catch (Throwable) {
                // Continue if maintenance mode flag fails
            }
        }

        $fullPath = Storage::disk($this->disk)->path($backup->file_path);

        try {
            $connection = config('database.default');
            $driver = config("database.connections.{$connection}.driver", 'pgsql');

            $this->restoreArchiveToDatabase($fullPath, $driver);

            $backup->update([
                'last_restored_at' => Carbon::now(),
                'status' => 'completed',
            ]);

            $this->logAudit('backup_restored', $backup, [
                'backup_id' => $backup->id,
                'filename' => $backup->filename,
                'safety_backup_id' => $safetyBackup->id,
                'driver' => $driver,
            ], 'platform_administration', 'critical');

            return [
                'success' => true,
                'message' => "Database successfully restored from '{$backup->filename}'. Safety snapshot #{$safetyBackup->id} was created.",
                'safety_backup_id' => $safetyBackup->id,
            ];
        } catch (Throwable $e) {
            $this->logAudit('backup_restore_failed', $backup, [
                'backup_id' => $backup->id,
                'error' => substr(strip_tags($e->getMessage()), 0, 255),
                'safety_backup_id' => $safetyBackup->id,
            ], 'security_events', 'critical');

            throw new Exception('Restore operation failed: '.$e->getMessage());
        } finally {
            // Restore prior maintenance mode state
            if (! $wasMaintenanceActive && $this->maintenanceService->isActive()) {
                try {
                    $this->maintenanceService->disable();
                } catch (Throwable) {
                    // Ignore maintenance disable error
                }
            }
        }
    }

    /**
     * Download backup file securely and audit action.
     */
    public function downloadBackup(PlatformBackup $backup, User $user): StreamedResponse
    {
        if (! $backup->existsInStorage()) {
            abort(404, 'Backup file not found in storage.');
        }

        $this->logAudit('backup_downloaded', $backup, [
            'backup_id' => $backup->id,
            'filename' => $backup->filename,
            'size_bytes' => $backup->size_bytes,
        ], 'security_events', 'warning');

        return Storage::disk($this->disk)->download($backup->file_path, $backup->filename, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * Delete backup from storage and audit action.
     */
    public function deleteBackup(PlatformBackup $backup, User $user): bool
    {
        $filename = $backup->filename;
        $size = $backup->size_bytes;

        if ($backup->existsInStorage()) {
            Storage::disk($this->disk)->delete($backup->file_path);
        }

        $deleted = $backup->delete();

        $this->logAudit('backup_deleted', null, [
            'backup_id' => $backup->id,
            'filename' => $filename,
            'size_bytes' => $size,
        ], 'platform_administration', 'warning');

        return (bool) $deleted;
    }

    /**
     * Prune old backups based on retention policy.
     */
    public function pruneOldBackups(): int
    {
        $retentionDays = (int) root_setting('backup_retention_days', 30);
        $maxCount = (int) root_setting('backup_max_count', 20);

        $prunedCount = 0;

        // 1. Prune by retention days (never prune recent backups)
        if ($retentionDays > 0) {
            $cutoff = Carbon::now()->subDays($retentionDays);
            $expiredBackups = PlatformBackup::query()
                ->where('created_at', '<', $cutoff)
                ->get();

            foreach ($expiredBackups as $backup) {
                if ($backup->existsInStorage()) {
                    Storage::disk($this->disk)->delete($backup->file_path);
                }
                $backup->delete();
                $prunedCount++;
            }
        }

        // 2. Prune by max count limit (preserve latest N backups)
        if ($maxCount > 0) {
            $totalCount = PlatformBackup::query()->count();
            if ($totalCount > $maxCount) {
                $toRemove = $totalCount - $maxCount;
                $oldestBackups = PlatformBackup::query()
                    ->orderBy('created_at', 'asc')
                    ->limit($toRemove)
                    ->get();

                foreach ($oldestBackups as $backup) {
                    if ($backup->existsInStorage()) {
                        Storage::disk($this->disk)->delete($backup->file_path);
                    }
                    $backup->delete();
                    $prunedCount++;
                }
            }
        }

        if ($prunedCount > 0) {
            $this->logAudit('backup_pruned', null, [
                'pruned_count' => $prunedCount,
                'retention_days' => $retentionDays,
                'max_count' => $maxCount,
            ], 'system_events', 'info');
        }

        return $prunedCount;
    }

    /**
     * Calculate health status, storage usage, and schedule diagnostics.
     */
    public function getHealthAndStatus(): array
    {
        $totalBackups = PlatformBackup::query()->count();
        $totalSizeBytes = (int) PlatformBackup::query()->sum('size_bytes');

        $latestBackup = PlatformBackup::query()->latest()->first();
        $latestCompleted = PlatformBackup::query()->where('status', 'completed')->latest()->first();
        $latestFailed = PlatformBackup::query()->where('status', 'failed')->latest()->first();
        $latestRestored = PlatformBackup::query()->whereNotNull('last_restored_at')->latest('last_restored_at')->first();

        $frequency = root_setting('backup_schedule_frequency', 'daily');
        $scheduleTime = root_setting('backup_schedule_time', '02:00');
        $retentionDays = (int) root_setting('backup_retention_days', 30);
        $maxCount = (int) root_setting('backup_max_count', 20);
        $autoPrune = (bool) root_setting('backup_auto_prune', true);

        // Determine health status
        $status = self::STATUS_HEALTHY;
        $statusMessage = 'Backups operational and up to date.';

        if ($latestFailed && (! $latestCompleted || $latestFailed->created_at->gt($latestCompleted->created_at))) {
            $status = self::STATUS_CRITICAL;
            $statusMessage = 'Most recent backup attempt failed.';
        } elseif (! $latestCompleted) {
            $status = self::STATUS_WARNING;
            $statusMessage = 'No completed backups found on record.';
        } elseif ($latestCompleted->created_at->lt(Carbon::now()->subDays(2))) {
            $status = self::STATUS_WARNING;
            $statusMessage = 'Backup is older than 48 hours. Fresh backup recommended.';
        }

        // Calculate next scheduled run
        $nextScheduled = $this->calculateNextRun($frequency, $scheduleTime);

        return [
            'status' => $status,
            'status_message' => $statusMessage,
            'total_backups' => $totalBackups,
            'total_size_bytes' => $totalSizeBytes,
            'total_size_formatted' => $this->formatBytes($totalSizeBytes),
            'latest_backup' => $latestBackup,
            'latest_completed' => $latestCompleted,
            'latest_failed' => $latestFailed,
            'latest_restored' => $latestRestored,
            'next_scheduled_run' => $nextScheduled,
            'schedule_settings' => [
                'frequency' => $frequency,
                'schedule_time' => $scheduleTime,
                'retention_days' => $retentionDays,
                'max_count' => $maxCount,
                'auto_prune' => $autoPrune,
            ],
        ];
    }

    /**
     * Compute next scheduled execution timestamp based on settings.
     */
    protected function calculateNextRun(string $frequency, string $time): ?string
    {
        if ($frequency === 'disabled') {
            return 'Disabled';
        }

        try {
            [$hour, $minute] = explode(':', $time);
            $next = Carbon::today()->setTime((int) $hour, (int) $minute);

            if ($next->isPast()) {
                $next = $next->addDay();
            }

            if ($frequency === 'weekly') {
                // Run on Sundays
                while ($next->dayOfWeek !== Carbon::SUNDAY) {
                    $next = $next->addDay();
                }
            }

            return $next->format('M d, Y H:i T');
        } catch (Throwable) {
            return 'Next scheduled cycle';
        }
    }

    /**
     * Dump PostgreSQL database.
     */
    protected function dumpPostgres(string $destinationFile): int
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}");

        $host = $config['host'] ?? '127.0.0.1';
        $port = $config['port'] ?? '5432';
        $database = $config['database'] ?? 'trimly';
        $username = $config['username'] ?? 'trimly_app';
        $password = $config['password'] ?? '';

        // Find pg_dump executable
        $pgDumpBinary = $this->findBinary('pg_dump');

        if ($pgDumpBinary) {
            // Write directly into gzip file using temporary uncompressed file or piped process
            $tempSql = sys_get_temp_dir().'/pg_dump_'.uniqid().'.sql';

            $command = [
                $pgDumpBinary,
                '--host='.$host,
                '--port='.$port,
                '--username='.$username,
                '--dbname='.$database,
                '--clean',
                '--if-exists',
                '--no-owner',
                '--no-privileges',
                '--exclude-table=sessions',
                '--exclude-table=cache',
                '--exclude-table=cache_locks',
                '--exclude-table=jobs',
                '--exclude-table=job_batches',
                '--exclude-table=failed_jobs',
                '--exclude-table=platform_backups',
                '--file='.$tempSql,
            ];

            $result = Process::env([
                'PGPASSWORD' => $password,
            ])->timeout(300)->run($command);

            if ($result->successful() && file_exists($tempSql) && filesize($tempSql) > 0) {
                // Compress to destination file
                $this->gzipFile($tempSql, $destinationFile);
                @unlink($tempSql);

                return count(Schema::getTableListing());
            }

            if (file_exists($tempSql)) {
                @unlink($tempSql);
            }
        }

        // Fallback: Dump tables through PDO if binary failed or unavailable
        return $this->dumpGenericPdo($destinationFile);
    }

    /**
     * Restore database from archive file to target connection.
     */
    public function restoreArchiveToDatabase(string $sourceArchive, ?string $driver = null): void
    {
        $connection = config('database.default');
        $driver = $driver ?? config("database.connections.{$connection}.driver", 'pgsql');

        if ($driver === 'pgsql') {
            $this->restorePostgres($sourceArchive);
        } elseif ($driver === 'sqlite') {
            $this->restoreSqlite($sourceArchive);
        } else {
            $this->restoreGenericPdo($sourceArchive);
        }
    }

    /**
     * Restore PostgreSQL database from gzip archive.
     */
    protected function restorePostgres(string $sourceArchive): void
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}");

        $host = $config['host'] ?? '127.0.0.1';
        $port = $config['port'] ?? '5432';
        $database = $config['database'] ?? 'trimly';
        $username = $config['username'] ?? 'trimly_app';
        $password = $config['password'] ?? '';

        $tempSql = sys_get_temp_dir().'/pg_restore_'.uniqid().'.sql';
        $this->gunzipFile($sourceArchive, $tempSql);

        $psqlBinary = $this->findBinary('psql');

        if ($psqlBinary) {
            $command = [
                $psqlBinary,
                '--host='.$host,
                '--port='.$port,
                '--username='.$username,
                '--dbname='.$database,
                '--file='.$tempSql,
            ];

            $result = Process::env([
                'PGPASSWORD' => $password,
            ])->timeout(600)->run($command);

            @unlink($tempSql);

            if (! $result->successful()) {
                throw new Exception('psql restore execution failed: '.$result->errorOutput());
            }

            return;
        }

        // Fallback: Execute SQL via PDO connection
        try {
            $sqlContent = file_get_contents($tempSql);
            @unlink($tempSql);

            DB::unprepared($sqlContent);
        } catch (Throwable $e) {
            @unlink($tempSql);
            throw $e;
        }
    }

    /**
     * Dump SQLite database.
     */
    protected function dumpSqlite(string $destinationFile): int
    {
        $connection = config('database.default');
        $dbPath = config("database.connections.{$connection}.database");

        // If in-memory SQLite (e.g. in testing), export schema and data
        if ($dbPath === ':memory:') {
            return $this->dumpGenericPdo($destinationFile);
        }

        if (file_exists($dbPath)) {
            $this->gzipFile($dbPath, $destinationFile);

            return count(Schema::getTableListing());
        }

        return $this->dumpGenericPdo($destinationFile);
    }

    /**
     * Restore SQLite database.
     */
    protected function restoreSqlite(string $sourceArchive): void
    {
        $connection = config('database.default');
        $dbPath = config("database.connections.{$connection}.database");

        if ($dbPath === ':memory:') {
            $tempSql = sys_get_temp_dir().'/sqlite_restore_'.uniqid().'.sql';
            $this->gunzipFile($sourceArchive, $tempSql);
            $sql = file_get_contents($tempSql);
            @unlink($tempSql);

            DB::unprepared($sql);

            return;
        }

        // Restore file database
        $tempDb = sys_get_temp_dir().'/sqlite_restore_'.uniqid().'.sqlite';
        $this->gunzipFile($sourceArchive, $tempDb);

        // Disconnect DB before swapping file
        DB::disconnect();
        copy($tempDb, $dbPath);
        @unlink($tempDb);
        DB::reconnect();
    }

    /**
     * Generic PDO dump fallback for any database driver.
     */
    protected function dumpGenericPdo(string $destinationFile): int
    {
        $tables = Schema::getTableListing();
        $tempSql = sys_get_temp_dir().'/pdo_dump_'.uniqid().'.sql';
        $fp = fopen($tempSql, 'w');

        if (! $fp) {
            throw new Exception('Unable to create temporary dump file.');
        }

        fwrite($fp, "-- Trimly Database Dump\n");
        fwrite($fp, '-- Generated: '.Carbon::now()->toIso8601String()."\n\n");

        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            fwrite($fp, "PRAGMA foreign_keys = OFF;\n\n");
        } elseif ($driver === 'pgsql') {
            fwrite($fp, "SET CONSTRAINTS ALL DEFERRED;\n\n");
        }

        $tableCount = 0;
        $ignoredTables = [
            'sessions',
            'cache',
            'cache_locks',
            'jobs',
            'job_batches',
            'failed_jobs',
            'platform_backups',
            'migrations',
        ];

        $cleanTables = [];
        foreach ($tables as $table) {
            $cleanTable = str_contains($table, '.') ? explode('.', $table)[1] : $table;
            if (! in_array($cleanTable, $ignoredTables) && ! str_starts_with($cleanTable, 'sqlite_')) {
                $cleanTables[] = $cleanTable;
            }
        }

        // Parent tables first for insertion
        $dependencyOrder = [
            'root_settings',
            'tenants',
            'branches',
            'users',
            'settings',
            'tenant_features',
            'business_hours',
            'website_settings',
            'services',
            'customers',
            'staff_availability',
            'appointments',
            'payments',
            'platform_notifications',
            'audit_logs',
        ];

        usort($cleanTables, function ($a, $b) use ($dependencyOrder) {
            $posA = array_search($a, $dependencyOrder);
            $posB = array_search($b, $dependencyOrder);
            $valA = ($posA === false) ? 999 : $posA;
            $valB = ($posB === false) ? 999 : $posB;

            return $valA <=> $valB;
        });

        // Phase 1: Clear data in reverse dependency order (child tables first)
        $reverseTables = array_reverse($cleanTables);
        foreach ($reverseTables as $cleanTable) {
            fwrite($fp, "DELETE FROM \"{$cleanTable}\";\n");
        }
        fwrite($fp, "\n");

        // Phase 2: Insert data in forward dependency order (parent tables first)
        foreach ($cleanTables as $cleanTable) {
            $tableCount++;
            $rows = DB::table($cleanTable)->cursor();
            foreach ($rows as $row) {
                $rowArray = (array) $row;
                $columns = array_map(fn ($col) => "\"{$col}\"", array_keys($rowArray));
                $values = array_map(function ($val) {
                    if (is_null($val)) {
                        return 'NULL';
                    }
                    if (is_bool($val)) {
                        return $val ? '1' : '0';
                    }

                    return DB::getPdo()->quote((string) $val);
                }, array_values($rowArray));

                $stmt = "INSERT INTO \"{$cleanTable}\" (".implode(', ', $columns).') VALUES ('.implode(', ', $values).");\n";
                fwrite($fp, $stmt);
            }
            fwrite($fp, "\n");
        }

        if ($driver === 'sqlite') {
            fwrite($fp, "PRAGMA foreign_keys = ON;\n");
        }

        fclose($fp);

        $this->gzipFile($tempSql, $destinationFile);
        @unlink($tempSql);

        return $tableCount;
    }

    /**
     * Restore database using generic PDO execution.
     */
    protected function restoreGenericPdo(string $sourceArchive): void
    {
        $tempSql = sys_get_temp_dir().'/pdo_restore_'.uniqid().'.sql';
        $this->gunzipFile($sourceArchive, $tempSql);
        $sql = file_get_contents($tempSql);
        @unlink($tempSql);

        DB::transaction(function () use ($sql) {
            DB::unprepared($sql);
        });
    }

    /**
     * Compress a source file using GZIP.
     */
    protected function gzipFile(string $source, string $destination): void
    {
        $srcHandle = fopen($source, 'rb');
        $dstHandle = gzopen($destination, 'wb9');

        if (! $srcHandle || ! $dstHandle) {
            throw new Exception('Failed opening files for GZIP compression.');
        }

        while (! feof($srcHandle)) {
            gzwrite($dstHandle, fread($srcHandle, 1024 * 512));
        }

        fclose($srcHandle);
        gzclose($dstHandle);
        chmod($destination, 0600);
    }

    /**
     * Decompress a GZIP archive into destination file.
     */
    protected function gunzipFile(string $source, string $destination): void
    {
        $srcHandle = gzopen($source, 'rb');
        $dstHandle = fopen($destination, 'wb');

        if (! $srcHandle || ! $dstHandle) {
            throw new Exception('Failed opening files for GZIP decompression.');
        }

        while (! gzeof($srcHandle)) {
            fwrite($dstHandle, gzread($srcHandle, 1024 * 512));
        }

        gzclose($srcHandle);
        fclose($dstHandle);
        chmod($destination, 0600);
    }

    /**
     * Locate binary path on system.
     */
    protected function findBinary(string $binary): ?string
    {
        $standardPaths = [
            "/opt/homebrew/bin/{$binary}",
            "/usr/local/bin/{$binary}",
            "/usr/bin/{$binary}",
        ];

        foreach ($standardPaths as $path) {
            if (file_exists($path) && is_executable($path)) {
                return $path;
            }
        }

        $which = Process::run("which {$binary}");
        if ($which->successful() && ! empty(trim($which->output()))) {
            return trim($which->output());
        }

        return null;
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $size = (float) $bytes;

        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }

        return round($size, 2).' '.$units[$i];
    }
}
