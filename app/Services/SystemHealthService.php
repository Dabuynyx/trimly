<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SystemHealthService
{
    public const STATUS_HEALTHY = 'HEALTHY';
    public const STATUS_WARNING = 'WARNING';
    public const STATUS_CRITICAL = 'CRITICAL';
    public const STATUS_UNAVAILABLE = 'UNAVAILABLE';

    /**
     * Record a scheduler execution heartbeat in cache.
     */
    public static function recordSchedulerHeartbeat(): void
    {
        try {
            Cache::put('system_health:scheduler_last_heartbeat', now()->toIso8601String(), now()->addDays(7));
        } catch (Throwable) {
            // Ignore cache write failure
        }
    }

    /**
     * Record an active queue worker loop heartbeat in cache.
     */
    public static function recordWorkerHeartbeat(): void
    {
        try {
            Cache::put('system_health:worker_last_heartbeat', now()->toIso8601String(), now()->addDays(7));
        } catch (Throwable) {
            // Ignore cache write failure
        }
    }

    /**
     * Run all health checks and aggregate system diagnostics.
     *
     * @return array<string, mixed>
     */
    public function checkAll(): array
    {
        $checkedAt = now();
        $timestamp = $checkedAt->format('Y-m-d H:i:s T');
        $timestampIso = $checkedAt->toIso8601String();

        $appCheck = $this->checkApplication();
        $dbCheck = $this->checkDatabase();
        $storageCheck = $this->checkStorage();
        $cacheCheck = $this->checkCache();
        $queueCheck = $this->checkQueue();
        $scheduleCheck = $this->checkScheduledTasks();

        $activeErrors = $this->getRecentErrors(limit: 10);
        $categorizedErrors = $this->getCategorizedErrors(limit: 10, windowMinutes: 60);
        $historicalErrors = $categorizedErrors['historical'];
        $recentFailedJobs = $queueCheck['recent_failed_jobs'] ?? [];
        $recentActivity = $this->getRecentActivity();

        $activeCount = count($activeErrors);
        $historicalCount = count($historicalErrors);
        $failedJobsCount = count($recentFailedJobs);
        $totalActiveIssues = $activeCount + $failedJobsCount;

        if ($totalActiveIssues > 5) {
            $errorsStatus = self::STATUS_CRITICAL;
        } elseif ($totalActiveIssues > 0) {
            $errorsStatus = self::STATUS_WARNING;
        } else {
            $errorsStatus = self::STATUS_HEALTHY;
        }

        $errorsCheck = [
            'name' => 'Errors & Issues',
            'status' => $errorsStatus,
            'active_errors' => $activeCount,
            'failed_jobs' => $failedJobsCount,
            'historical_errors' => $historicalCount,
            'diagnostic' => $totalActiveIssues > 0
                ? "{$totalActiveIssues} active operational issue(s) detected in the last 60 minutes"
                : ($historicalCount > 0 ? "0 active operational issues ({$historicalCount} historical/test entries ignored)" : 'No operational errors recorded'),
        ];

        $components = [
            'application' => $appCheck,
            'database' => $dbCheck,
            'storage' => $storageCheck,
            'cache' => $cacheCheck,
            'queue' => $queueCheck,
            'schedule' => $scheduleCheck,
            'errors' => $errorsCheck,
        ];

        $overallStatus = $this->determineOverallStatus($components);

        // Record check timestamp in cache
        try {
            Cache::put('system_health:last_checked_at', $timestampIso, now()->addDays(7));
        } catch (Throwable) {
            // Ignore cache write failure here to not affect result
        }

        $errorsDetail = $totalActiveIssues > 0
            ? "{$totalActiveIssues} active issue" . ($totalActiveIssues === 1 ? '' : 's')
            : ($historicalCount > 0 ? "0 active ({$historicalCount} historical)" : '0 recorded issues');

        return [
            'status' => $overallStatus,
            'timestamp' => $timestamp,
            'timestamp_iso' => $timestampIso,
            'summary' => [
                'system_status' => [
                    'status' => $overallStatus,
                    'label' => 'System Status',
                    'detail' => $overallStatus === self::STATUS_HEALTHY ? 'All systems operational' : 'Issues detected',
                ],
                'database' => [
                    'status' => $dbCheck['status'],
                    'label' => 'Database',
                    'detail' => ($dbCheck['status'] === self::STATUS_HEALTHY)
                        ? ($dbCheck['latency_ms'] !== null ? "{$dbCheck['latency_ms']} ms latency" : 'Connected')
                        : 'Connection issue',
                ],
                'storage' => [
                    'status' => $storageCheck['status'],
                    'label' => 'Storage',
                    'detail' => ($storageCheck['disk_usage_percentage'] !== null)
                        ? "{$storageCheck['disk_usage_percentage']}% host volume used"
                        : ($storageCheck['writable'] ? 'Writable' : 'Unwritable'),
                ],
                'queue' => [
                    'status' => $queueCheck['status'],
                    'label' => 'Queue',
                    'detail' => "{$queueCheck['pending_jobs']} pending, {$queueCheck['failed_jobs']} failed",
                ],
                'errors' => [
                    'status' => $errorsStatus,
                    'label' => 'Errors & Issues',
                    'detail' => $errorsDetail,
                ],
            ],
            'components' => $components,
            'recent_errors' => $activeErrors,
            'historical_errors' => $historicalErrors,
            'recent_failed_jobs' => $recentFailedJobs,
            'recent_activity' => $recentActivity,
        ];
    }

    /**
     * Check Application runtime and configuration.
     *
     * @return array<string, mixed>
     */
    public function checkApplication(): array
    {
        try {
            $phpVersion = PHP_VERSION;
            $laravelVersion = app()->version();
            $environment = app()->environment();
            $debugMode = (bool) config('app.debug');

            $maintenancePlatform = (bool) root_setting('general_maintenance_mode', false);
            $maintenanceNative = app()->isDownForMaintenance();
            $maintenanceActive = $maintenancePlatform || $maintenanceNative;

            $maintenanceDetail = 'Operational (Disabled)';
            if ($maintenancePlatform && $maintenanceNative) {
                $maintenanceDetail = 'Active (Platform & Artisan)';
            } elseif ($maintenancePlatform) {
                $maintenanceDetail = 'Active (Platform Root Setting)';
            } elseif ($maintenanceNative) {
                $maintenanceDetail = 'Active (Laravel Maintenance)';
            }

            $uptime = $this->getServerUptime();

            $status = self::STATUS_HEALTHY;
            if ($maintenanceActive) {
                $status = self::STATUS_WARNING;
            } elseif ($debugMode && in_array($environment, ['production', 'staging'])) {
                $status = self::STATUS_WARNING;
            }

            return [
                'name' => 'Application Runtime',
                'status' => $status,
                'php_version' => $phpVersion,
                'laravel_version' => $laravelVersion,
                'environment' => $environment,
                'debug_mode' => $debugMode,
                'maintenance_mode' => [
                    'active' => $maintenanceActive,
                    'status_text' => $maintenanceDetail,
                    'platform_setting' => $maintenancePlatform,
                    'native_flag' => $maintenanceNative,
                ],
                'server_uptime' => $uptime,
                'diagnostic' => "Running PHP {$phpVersion} on Laravel {$laravelVersion} ({$environment})",
            ];
        } catch (Throwable $e) {
            return [
                'name' => 'Application Runtime',
                'status' => self::STATUS_CRITICAL,
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'environment' => app()->environment(),
                'debug_mode' => (bool) config('app.debug'),
                'maintenance_mode' => [
                    'active' => false,
                    'status_text' => 'Unknown',
                ],
                'server_uptime' => 'Unavailable',
                'diagnostic' => 'Application check failed: ' . $this->sanitizeMessage($e->getMessage()),
            ];
        }
    }

    /**
     * Check Database connectivity, latency, and PostgreSQL information.
     *
     * @return array<string, mixed>
     */
    public function checkDatabase(): array
    {
        $connectionName = config('database.default');

        try {
            $start = microtime(true);
            DB::connection()->select('SELECT 1');
            $latencyMs = round((microtime(true) - $start) * 1000, 2);

            $driver = DB::connection()->getDriverName();
            $databaseName = DB::connection()->getDatabaseName();

            // Record successful check timestamp
            $lastSuccess = now()->toIso8601String();
            try {
                Cache::put('system_health:last_db_success', $lastSuccess, now()->addDays(7));
            } catch (Throwable) {
                // Ignore cache failure
            }

            $isPostgres = ($driver === 'pgsql');
            $postgresDetails = null;

            if ($isPostgres) {
                $postgresDetails = $this->getPostgresDetails();
            }

            $status = self::STATUS_HEALTHY;
            if ($latencyMs > 500) {
                $status = self::STATUS_WARNING;
            }

            return [
                'name' => 'Database',
                'status' => $status,
                'connected' => true,
                'connection_name' => $connectionName,
                'driver' => $driver,
                'database_name' => $databaseName,
                'latency_ms' => $latencyMs,
                'is_postgres' => $isPostgres,
                'postgres_details' => $postgresDetails,
                'last_successful_check' => $lastSuccess,
                'diagnostic' => "Connected to {$driver} ({$databaseName}) in {$latencyMs} ms",
            ];
        } catch (Throwable $e) {
            $lastRecordedSuccess = null;
            try {
                $lastRecordedSuccess = Cache::get('system_health:last_db_success');
            } catch (Throwable) {
                // Ignore cache failure
            }

            return [
                'name' => 'Database',
                'status' => self::STATUS_CRITICAL,
                'connected' => false,
                'connection_name' => $connectionName,
                'driver' => config("database.connections.{$connectionName}.driver", 'unknown'),
                'database_name' => config("database.connections.{$connectionName}.database", 'unknown'),
                'latency_ms' => null,
                'is_postgres' => config("database.connections.{$connectionName}.driver") === 'pgsql',
                'postgres_details' => null,
                'last_successful_check' => $lastRecordedSuccess ?? 'No successful check recorded',
                'diagnostic' => 'Database connection failed: ' . $this->sanitizeMessage($e->getMessage()),
            ];
        }
    }

    /**
     * Check Storage writability and disk capacity.
     *
     * @return array<string, mixed>
     */
    public function checkStorage(): array
    {
        $defaultDisk = config('filesystems.default', 'local');

        try {
            $storagePath = storage_path();
            $frameworkPath = storage_path('framework');
            $logsPath = storage_path('logs');

            $isStorageWritable = is_writable($storagePath);
            $isFrameworkWritable = is_dir($frameworkPath) ? is_writable($frameworkPath) : false;
            $isLogsWritable = is_dir($logsPath) ? is_writable($logsPath) : false;

            // Perform live test write/read/delete verification probe
            $testKey = 'health_probe_' . uniqid() . '.txt';
            $probePayload = 'trimly-health-probe-' . bin2hex(random_bytes(8));
            $writeSuccess = false;
            $readSuccess = false;
            $contentMatch = false;

            try {
                Storage::disk($defaultDisk)->put($testKey, $probePayload);
                $writeSuccess = Storage::disk($defaultDisk)->exists($testKey);
                if ($writeSuccess) {
                    $readPayload = Storage::disk($defaultDisk)->get($testKey);
                    $readSuccess = ($readPayload !== null);
                    $contentMatch = ($readPayload === $probePayload);
                    Storage::disk($defaultDisk)->delete($testKey);
                }
            } catch (Throwable) {
                $writeSuccess = false;
                $readSuccess = false;
                $contentMatch = false;
            }

            $probeVerified = $writeSuccess && $readSuccess && $contentMatch;

            // Host volume disk capacity calculations
            $freeBytes = @disk_free_space($storagePath);
            $totalBytes = @disk_total_space($storagePath);

            $freeFormatted = null;
            $totalFormatted = null;
            $usedPercentage = null;

            if ($freeBytes !== false && $totalBytes !== false && $totalBytes > 0) {
                $usedBytes = $totalBytes - $freeBytes;
                $usedPercentage = round(($usedBytes / $totalBytes) * 100, 1);
                $freeFormatted = $this->formatBytes($freeBytes);
                $totalFormatted = $this->formatBytes($totalBytes);
            }

            // Application-level storage measurement (shallow scan of logs and backups)
            $appStorageBytes = 0;
            if (is_dir($logsPath)) {
                foreach (@scandir($logsPath) ?: [] as $file) {
                    if ($file !== '.' && $file !== '..') {
                        $appStorageBytes += @filesize($logsPath . '/' . $file) ?: 0;
                    }
                }
            }
            $backupsPath = storage_path('app/private/backups');
            if (! is_dir($backupsPath)) {
                $backupsPath = storage_path('app/backups');
            }
            if (is_dir($backupsPath)) {
                foreach (@scandir($backupsPath) ?: [] as $file) {
                    if ($file !== '.' && $file !== '..') {
                        $appStorageBytes += @filesize($backupsPath . '/' . $file) ?: 0;
                    }
                }
            }
            $appStorageFormatted = $this->formatBytes($appStorageBytes);

            $status = self::STATUS_HEALTHY;
            if (! $isStorageWritable || ! $probeVerified) {
                $status = self::STATUS_CRITICAL;
            } elseif ($usedPercentage !== null && $usedPercentage >= 90) {
                $status = self::STATUS_CRITICAL;
            } elseif ($usedPercentage !== null && $usedPercentage >= 80) {
                $status = self::STATUS_WARNING;
            }

            $diagnostic = "Disk {$defaultDisk}: " . ($probeVerified ? 'Write & read verified' : 'Probe verification failed');
            if ($freeFormatted !== null && $totalFormatted !== null) {
                $diagnostic .= " (Host volume: {$freeFormatted} free of {$totalFormatted}, {$usedPercentage}% used; App storage: {$appStorageFormatted})";
            }

            return [
                'name' => 'Storage & Disk',
                'status' => $status,
                'default_disk' => $defaultDisk,
                'writable' => $isStorageWritable && $probeVerified,
                'probe_verified' => $probeVerified,
                'probe_write' => $writeSuccess,
                'probe_read' => $readSuccess && $contentMatch,
                'paths' => [
                    'storage' => ['path' => $storagePath, 'writable' => $isStorageWritable],
                    'framework' => ['path' => $frameworkPath, 'writable' => $isFrameworkWritable],
                    'logs' => ['path' => $logsPath, 'writable' => $isLogsWritable],
                ],
                'disk_free_bytes' => $freeBytes !== false ? $freeBytes : null,
                'disk_total_bytes' => $totalBytes !== false ? $totalBytes : null,
                'disk_free_formatted' => $freeFormatted,
                'disk_total_formatted' => $totalFormatted,
                'disk_usage_percentage' => $usedPercentage,
                'host_volume_free_formatted' => $freeFormatted,
                'host_volume_total_formatted' => $totalFormatted,
                'app_storage_bytes' => $appStorageBytes,
                'app_storage_formatted' => $appStorageFormatted,
                'diagnostic' => $diagnostic,
            ];
        } catch (Throwable $e) {
            return [
                'name' => 'Storage & Disk',
                'status' => self::STATUS_CRITICAL,
                'default_disk' => $defaultDisk,
                'writable' => false,
                'probe_verified' => false,
                'probe_write' => false,
                'probe_read' => false,
                'paths' => [],
                'disk_free_bytes' => null,
                'disk_total_bytes' => null,
                'disk_free_formatted' => 'Unavailable',
                'disk_total_formatted' => 'Unavailable',
                'disk_usage_percentage' => null,
                'host_volume_free_formatted' => 'Unavailable',
                'host_volume_total_formatted' => 'Unavailable',
                'app_storage_bytes' => 0,
                'app_storage_formatted' => '0 B',
                'diagnostic' => 'Storage check failed: ' . $this->sanitizeMessage($e->getMessage()),
            ];
        }
    }

    /**
     * Check Cache store and perform a live read/write cycle.
     *
     * @return array<string, mixed>
     */
    public function checkCache(): array
    {
        $defaultStore = config('cache.default', 'database');

        try {
            $testKey = 'health_probe_' . uniqid();
            $testValue = 'probe_' . time();

            $start = microtime(true);
            Cache::put($testKey, $testValue, now()->addSeconds(30));
            $retrieved = Cache::get($testKey);
            Cache::forget($testKey);
            $latencyMs = round((microtime(true) - $start) * 1000, 2);

            $isOperational = ($retrieved === $testValue);

            $status = $isOperational ? self::STATUS_HEALTHY : self::STATUS_CRITICAL;
            if ($isOperational && $latencyMs > 250) {
                $status = self::STATUS_WARNING;
            }

            return [
                'name' => 'Cache System',
                'status' => $status,
                'default_store' => $defaultStore,
                'latency_ms' => $latencyMs,
                'operational' => $isOperational,
                'diagnostic' => $isOperational
                    ? "Store '{$defaultStore}' responding in {$latencyMs} ms"
                    : "Store '{$defaultStore}' failed value verification",
            ];
        } catch (Throwable $e) {
            return [
                'name' => 'Cache System',
                'status' => self::STATUS_CRITICAL,
                'default_store' => $defaultStore,
                'latency_ms' => null,
                'operational' => false,
                'diagnostic' => 'Cache store check failed: ' . $this->sanitizeMessage($e->getMessage()),
            ];
        }
    }

    /**
     * Check Queue status, pending jobs, and failed jobs.
     *
     * @return array<string, mixed>
     */
    public function checkQueue(): array
    {
        $connection = config('queue.default', 'database');

        try {
            $pendingJobs = 0;
            $failedJobsCount = 0;
            $recentFailedJobs = [];

            // Check jobs table if accessible
            if (Schema::hasTable('jobs')) {
                $pendingJobs = DB::table('jobs')->count();
            }

            // Check failed_jobs table
            if (Schema::hasTable('failed_jobs')) {
                $failedJobsCount = DB::table('failed_jobs')->count();

                $rawFailedJobs = DB::table('failed_jobs')
                    ->latest('failed_at')
                    ->limit(5)
                    ->get();

                foreach ($rawFailedJobs as $job) {
                    $jobName = 'Unknown Job';
                    if (! empty($job->payload)) {
                        $payload = json_decode($job->payload, true);
                        if (is_array($payload)) {
                            $jobName = $payload['displayName'] ?? ($payload['data']['commandName'] ?? 'Queued Job');
                        }
                    }

                    $exceptionLine = 'Unknown error';
                    if (! empty($job->exception)) {
                        $lines = explode("\n", (string) $job->exception);
                        $exceptionLine = trim($lines[0] ?? '');
                    }

                    $recentFailedJobs[] = [
                        'id' => $job->id,
                        'uuid' => $job->uuid ?? null,
                        'connection' => $job->connection ?? $connection,
                        'queue' => $job->queue ?? 'default',
                        'name' => $jobName,
                        'exception' => $this->sanitizeMessage($exceptionLine),
                        'failed_at' => $job->failed_at ?? null,
                    ];
                }
            }

            // Worker heartbeat check
            $workerLastHeartbeat = null;
            try {
                $workerLastHeartbeat = Cache::get('system_health:worker_last_heartbeat');
            } catch (Throwable) {}

            $workerActive = false;
            $workerStatusText = 'No worker heartbeat detected';
            $workerLastSeenHuman = null;
            $isSync = ($connection === 'sync');
            $isLocalOrTesting = app()->environment('local', 'testing');

            if ($isSync) {
                $workerActive = true;
                $workerStatusText = 'Sync connection (Workers not required)';
            } elseif ($workerLastHeartbeat) {
                try {
                    $dt = \Carbon\Carbon::parse($workerLastHeartbeat);
                    $diffSeconds = abs(now()->diffInSeconds($dt));
                    $workerLastSeenHuman = $dt->diffForHumans();

                    if ($diffSeconds <= 90) { // 90 seconds
                        $workerActive = true;
                        $workerStatusText = "Active (Last heartbeat {$workerLastSeenHuman})";
                    } else {
                        $workerActive = false;
                        $workerStatusText = "Stale (Last seen {$workerLastSeenHuman})";
                    }
                } catch (Throwable) {}
            } elseif ($isLocalOrTesting) {
                $workerStatusText = 'Standby (Local dev — no worker daemon active)';
            }

            // Status determination
            $status = self::STATUS_HEALTHY;
            if ($failedJobsCount > 10) {
                $status = self::STATUS_CRITICAL;
            } elseif ($failedJobsCount > 0) {
                $status = self::STATUS_WARNING;
            } elseif (! $isSync && ! $workerActive) {
                if ($pendingJobs > 0) {
                    $status = $isLocalOrTesting ? self::STATUS_WARNING : self::STATUS_CRITICAL;
                } else {
                    $status = $isLocalOrTesting ? self::STATUS_HEALTHY : self::STATUS_WARNING;
                }
            }

            $diagnostic = "Connection '{$connection}': {$pendingJobs} pending, {$failedJobsCount} failed";
            if (! $isSync) {
                $diagnostic .= " • Worker: {$workerStatusText}";
            }

            return [
                'name' => 'Queue & Workers',
                'status' => $status,
                'connection' => $connection,
                'pending_jobs' => $pendingJobs,
                'failed_jobs' => $failedJobsCount,
                'recent_failed_jobs' => $recentFailedJobs,
                'worker' => [
                    'active' => $workerActive,
                    'status_text' => $workerStatusText,
                    'last_seen' => $workerLastHeartbeat,
                    'last_seen_human' => $workerLastSeenHuman,
                ],
                'diagnostic' => $diagnostic,
            ];
        } catch (Throwable $e) {
            return [
                'name' => 'Queue / Workers',
                'status' => self::STATUS_UNAVAILABLE,
                'connection' => $connection,
                'pending_jobs' => 0,
                'failed_jobs' => 0,
                'recent_failed_jobs' => [],
                'worker' => [
                    'active' => false,
                    'status_text' => 'Unavailable',
                    'last_seen' => null,
                    'last_seen_human' => null,
                ],
                'diagnostic' => 'Queue check unavailable: ' . $this->sanitizeMessage($e->getMessage()),
            ];
        }
    }

    /**
     * Check Scheduled Tasks configured in the application.
     *
     * @return array<string, mixed>
     */
    public function checkScheduledTasks(): array
    {
        try {
            /** @var Schedule $schedule */
            $schedule = app(Schedule::class);

            // In Laravel 11, console routes are only loaded during console kernel execution.
            // If running in an HTTP request and schedule events are empty, load routes/console.php.
            if (empty($schedule->events())) {
                $consoleRoutes = base_path('routes/console.php');
                if (file_exists($consoleRoutes)) {
                    require $consoleRoutes;
                }
            }

            $events = $schedule->events();

            $tasks = [];
            foreach ($events as $event) {
                $command = $event->command ?? $event->description ?? 'Closure / Custom task';
                // Remove PHP executable prefix e.g. '/path/to/php' 'artisan' or php artisan
                $cleanCommand = preg_replace('/^.*?[\'"]?artisan[\'"]?\s*/', 'artisan ', (string) $command);

                $tasks[] = [
                    'command' => $this->sanitizeMessage($cleanCommand),
                    'expression' => $event->expression,
                    'timezone' => $event->timezone ?? config('app.timezone', 'UTC'),
                ];
            }

            $count = count($tasks);

            // Check scheduler heartbeat
            $lastHeartbeat = null;
            try {
                $lastHeartbeat = Cache::get('system_health:scheduler_last_heartbeat');
            } catch (Throwable) {}

            $heartbeatActive = false;
            $heartbeatStatusText = 'Inactive (No heartbeat recorded)';
            $lastSeenHuman = null;

            if ($lastHeartbeat) {
                try {
                    $dt = \Carbon\Carbon::parse($lastHeartbeat);
                    $diffSeconds = abs(now()->diffInSeconds($dt));
                    $lastSeenHuman = $dt->diffForHumans();

                    if ($diffSeconds <= 150) { // 2.5 minutes
                        $heartbeatActive = true;
                        $heartbeatStatusText = "Active (Last run {$lastSeenHuman})";
                    } else {
                        $heartbeatActive = false;
                        $heartbeatStatusText = "Stale (Last run {$lastSeenHuman})";
                    }
                } catch (Throwable) {}
            } elseif (app()->environment('local', 'testing')) {
                $heartbeatStatusText = 'Standby (Local dev — daemon not active)';
            }

            $status = self::STATUS_HEALTHY;
            $isLocalOrTesting = app()->environment('local', 'testing');

            if ($count === 0) {
                $status = $isLocalOrTesting ? self::STATUS_HEALTHY : self::STATUS_WARNING;
            } elseif (! $heartbeatActive) {
                if (! $isLocalOrTesting) {
                    $status = self::STATUS_CRITICAL;
                } else {
                    $status = self::STATUS_HEALTHY;
                }
            }

            $diagnostic = "{$count} scheduled task(s) configured";
            if ($heartbeatActive) {
                $diagnostic .= " • Scheduler running ({$heartbeatStatusText})";
            } elseif ($isLocalOrTesting) {
                $diagnostic .= " • Daemon inactive (expected in {$this->sanitizeMessage(app()->environment())})";
            } else {
                $diagnostic .= ' • WARNING: Scheduler daemon not running!';
            }

            return [
                'name' => 'Scheduled Tasks',
                'status' => $status,
                'configured_tasks_count' => $count,
                'tasks' => $tasks,
                'heartbeat' => [
                    'active' => $heartbeatActive,
                    'status_text' => $heartbeatStatusText,
                    'last_seen' => $lastHeartbeat,
                    'last_seen_human' => $lastSeenHuman,
                ],
                'diagnostic' => $diagnostic,
            ];
        } catch (Throwable $e) {
            return [
                'name' => 'Scheduled Tasks',
                'status' => self::STATUS_WARNING,
                'configured_tasks_count' => 0,
                'tasks' => [],
                'heartbeat' => [
                    'active' => false,
                    'status_text' => 'Inspection failed',
                    'last_seen' => null,
                    'last_seen_human' => null,
                ],
                'diagnostic' => 'Schedule inspection unavailable: ' . $this->sanitizeMessage($e->getMessage()),
            ];
        }
    }

    /**
     * Parse and categorize errors from storage/logs/laravel.log.
     *
     * @return array{active: array<int, array<string, mixed>>, historical: array<int, array<string, mixed>>}
     */
    public function getCategorizedErrors(int $limit = 10, int $windowMinutes = 60): array
    {
        $logPath = storage_path('logs/laravel.log');

        if (! file_exists($logPath) || ! is_readable($logPath)) {
            return ['active' => [], 'historical' => []];
        }

        try {
            $fileSize = filesize($logPath);
            if ($fileSize === 0) {
                return ['active' => [], 'historical' => []];
            }

            // Read the tail portion of the file (up to 128KB)
            $readBytes = min($fileSize, 131072);
            $handle = fopen($logPath, 'rb');
            if (! $handle) {
                return ['active' => [], 'historical' => []];
            }

            fseek($handle, -$readBytes, SEEK_END);
            $content = fread($handle, $readBytes);
            fclose($handle);

            if (! is_string($content)) {
                return ['active' => [], 'historical' => []];
            }

            $lines = explode("\n", $content);
            $activeErrors = [];
            $historicalErrors = [];

            // Pattern for standard Laravel log line
            $pattern = '/^\[(?P<timestamp>\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] (?P<env>[a-zA-Z0-9_\-]+)\.(?P<level>EMERGENCY|ALERT|CRITICAL|ERROR|WARNING): (?P<message>.*)$/';

            $currentEnv = app()->environment();
            $cutoff = now()->subMinutes($windowMinutes);

            for ($i = count($lines) - 1; $i >= 0; $i--) {
                $line = trim($lines[$i]);
                if (preg_match($pattern, $line, $matches)) {
                    $logTimestamp = $matches['timestamp'];
                    $logEnv = $matches['env'];
                    $logLevel = strtoupper($matches['level']);
                    $rawMessage = $matches['message'];

                    // Classification: detect test suite runs and disposable test scratch databases
                    $isDisposable = str_contains($rawMessage, 'disposable_e2e_') || str_contains($rawMessage, 'Connection: disposable');
                    $isTestSuite = ($logEnv === 'testing') || $isDisposable;

                    $errorRecord = [
                        'timestamp' => $logTimestamp,
                        'environment' => $logEnv,
                        'level' => $logLevel,
                        'message' => $this->sanitizeMessage($rawMessage),
                        'is_test' => $isTestSuite,
                        'classification' => $isDisposable ? 'Disposable Test Database' : ($isTestSuite ? 'Test Suite (PHPUnit)' : 'Application Runtime'),
                    ];

                    $logTime = null;
                    try {
                        $logTime = \Carbon\Carbon::parse($logTimestamp);
                    } catch (Throwable) {}

                    $isWithinWindow = $logTime ? $logTime->greaterThanOrEqualTo($cutoff) : false;

                    // An error is "active operational" if:
                    // 1. It occurred within the recent time window.
                    // 2. It is not from a disposable/test scratch run.
                    // 3. Its environment matches the current application environment (or current is testing).
                    $isRelevantToCurrentEnv = ($currentEnv === 'testing') || (! $isTestSuite && $logEnv === $currentEnv);

                    if ($isWithinWindow && $isRelevantToCurrentEnv) {
                        if (count($activeErrors) < $limit) {
                            $activeErrors[] = $errorRecord;
                        }
                    } else {
                        if (count($historicalErrors) < $limit) {
                            $historicalErrors[] = $errorRecord;
                        }
                    }

                    if (count($activeErrors) >= $limit && count($historicalErrors) >= $limit) {
                        break;
                    }
                }
            }

            return [
                'active' => $activeErrors,
                'historical' => $historicalErrors,
            ];
        } catch (Throwable) {
            return ['active' => [], 'historical' => []];
        }
    }

    /**
     * Get recent application errors parsed from storage/logs/laravel.log.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRecentErrors(int $limit = 10): array
    {
        return $this->getCategorizedErrors($limit)['active'];
    }

    /**
     * Get recent system and security activity from the existing AuditLog table.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRecentActivity(int $limit = 10): array
    {
        try {
            if (! Schema::hasTable('audit_logs')) {
                return [];
            }

            $logs = AuditLog::query()
                ->with(['user:id,name,email,role', 'tenant:id,name,slug'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit($limit)
                ->get();

            return $logs->map(function (AuditLog $log) {
                return [
                    'id' => $log->id,
                    'event' => $log->event,
                    'category' => $log->category ?? 'system',
                    'severity' => $log->severity ?? 'info',
                    'actor_name' => $log->user?->name ?? 'System',
                    'actor_email' => $log->user?->email,
                    'tenant_name' => $log->tenant?->name ?? 'Global Platform',
                    'created_at' => $log->created_at?->format('Y-m-d H:i:s') ?? 'N/A',
                    'created_at_human' => $log->created_at?->diffForHumans() ?? 'N/A',
                ];
            })->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Determine overall system status across all components.
     *
     * @param  array<string, array<string, mixed>>  $components
     */
    public function determineOverallStatus(array $components): string
    {
        $hasCritical = false;
        $hasWarning = false;
        $hasUnavailable = false;

        foreach ($components as $component) {
            $status = $component['status'] ?? self::STATUS_HEALTHY;

            if ($status === self::STATUS_CRITICAL) {
                $hasCritical = true;
            } elseif ($status === self::STATUS_UNAVAILABLE) {
                $hasUnavailable = true;
            } elseif ($status === self::STATUS_WARNING) {
                $hasWarning = true;
            }
        }

        if ($hasCritical) {
            return self::STATUS_CRITICAL;
        }

        if ($hasUnavailable) {
            return self::STATUS_UNAVAILABLE;
        }

        if ($hasWarning) {
            return self::STATUS_WARNING;
        }

        return self::STATUS_HEALTHY;
    }

    /**
     * Safely query PostgreSQL specific diagnostics.
     *
     * @return array<string, mixed>|null
     */
    protected function getPostgresDetails(): ?array
    {
        try {
            $versionRow = DB::select('SELECT version() as version');
            $fullVersion = $versionRow[0]->version ?? 'PostgreSQL';

            $sizeRow = DB::select('SELECT pg_size_pretty(pg_database_size(current_database())) as size');
            $dbSize = $sizeRow[0]->size ?? 'Unknown';

            $connectionsRow = DB::select('SELECT count(*) as count FROM pg_stat_activity WHERE datname = current_database()');
            $activeConnections = $connectionsRow[0]->count ?? 1;

            return [
                'version' => $fullVersion,
                'database_size' => $dbSize,
                'active_connections' => (int) $activeConnections,
            ];
        } catch (Throwable) {
            return [
                'version' => 'PostgreSQL (query restricted)',
                'database_size' => 'Unknown',
                'active_connections' => 1,
            ];
        }
    }

    /**
     * Safely read server uptime.
     */
    protected function getServerUptime(): string
    {
        // 1. Check /proc/uptime (Linux environments)
        if (@file_exists('/proc/uptime') && is_readable('/proc/uptime')) {
            $uptimeContent = @file_get_contents('/proc/uptime');
            if ($uptimeContent !== false) {
                $seconds = (int) floatval(explode(' ', trim($uptimeContent))[0] ?? 0);
                if ($seconds > 0) {
                    return $this->formatUptimeSeconds($seconds);
                }
            }
        }

        // 2. Safe shell command fallback (e.g. macOS / Darwin / Unix)
        if ($this->isCommandExecutionSafe()) {
            try {
                $output = @shell_exec('uptime 2>&1');
                if ($output && is_string($output)) {
                    $cleaned = trim($output);
                    if (preg_match('/up\s+([^,]+(?:,[^,]+)?)/i', $cleaned, $matches)) {
                        return 'Up ' . trim($matches[1]);
                    }
                    if (strlen($cleaned) < 80) {
                        return $cleaned;
                    }
                }
            } catch (Throwable) {
                // Command failed or prohibited
            }
        }

        return 'Unavailable (Host restricted / not supported)';
    }

    /**
     * Check if shell command execution is permitted and safe.
     */
    protected function isCommandExecutionSafe(): bool
    {
        if (! function_exists('shell_exec')) {
            return false;
        }

        $disabled = explode(',', (string) ini_get('disable_functions'));
        $disabled = array_map('trim', $disabled);

        return ! in_array('shell_exec', $disabled, true);
    }

    /**
     * Format raw seconds into days, hours, and minutes.
     */
    protected function formatUptimeSeconds(int $seconds): string
    {
        $days = floor($seconds / 86400);
        $hours = floor(($seconds % 86400) / 3600);
        $minutes = floor(($seconds % 3600) / 60);

        $parts = [];
        if ($days > 0) {
            $parts[] = "{$days}d";
        }
        if ($hours > 0 || $days > 0) {
            $parts[] = "{$hours}h";
        }
        $parts[] = "{$minutes}m";

        return 'Up ' . implode(' ', $parts);
    }

    /**
     * Format byte values into human-readable strings.
     */
    protected function formatBytes(float $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= (1 << (10 * $pow));

        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    /**
     * Sanitize string output to prevent leaking credentials, tokens, secrets, PII, and system paths.
     */
    public function sanitizeMessage(string $message): string
    {
        // Strip trailing stack traces or giant vendor dump references
        if (preg_match('/^(.*?)(?:\s*\{"userId":|\s*\{"exception":|\s*\[stacktrace\]|\s*#\d+\s+)/s', $message, $matches)) {
            $message = trim($matches[1]);
        }

        // Redact database passwords in connection strings or DSNs
        $message = preg_replace('/password=[^\s;&]+/i', 'password=********', $message);
        $message = preg_replace('/:\/\/([^:]+):([^@]+)@/', '://$1:********@', $message);

        // Redact bearer tokens or api keys
        $message = preg_replace('/(bearer\s+)[a-zA-Z0-9_\-\.]{10,}/i', '$1********', $message);
        $message = preg_replace('/(key|token|secret|password|api_key)=[\'\"]?[^\'\"\s&]+[\'\"]?/i', '$1=********', $message);

        // Redact email addresses to protect PII
        $message = preg_replace('/[a-zA-Z0-9_.+-]+@[a-zA-Z0-9-]+\.[a-zA-Z0-9-.]+/', '[email redacted]', $message);

        // Redact phone numbers
        $message = preg_replace('/(\+?[0-9]{1,3}[-.\s]?)?(\(?[0-9]{3}\)?[-.\s]?)[0-9]{3}[-.\s]?[0-9]{4}/', '[phone redacted]', $message);

        // Redact SQL VALUES payload tuples
        $message = preg_replace('/values\s*\([^)]+\)/i', 'values (...)', $message);

        // Redact macOS/Linux temporary directory paths
        $message = preg_replace('/\/var\/folders\/[^\s;,)]+/', '[system_temp_path]', $message);

        // Strip local path prefix if long to keep diagnostics clean
        $basePath = base_path();
        if (! empty($basePath)) {
            $message = str_replace($basePath . '/', '', $message);
        }

        return $message;
    }
}
