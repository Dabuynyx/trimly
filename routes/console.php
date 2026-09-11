<?php

use App\Services\BackupService;
use App\Services\MaintenanceModeService;
use Carbon\Carbon;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('maintenance:check-schedule', function (MaintenanceModeService $service) {
    $result = $service->checkAndProcessSchedule();
    $this->info("Maintenance schedule evaluation: {$result['action']}");
})->purpose('Check and process pending maintenance start/end transitions');

Schedule::command('maintenance:check-schedule')->everyMinute();

Artisan::command('backup:run {--type=database_dump : Backup type (database_dump or safety_snapshot)}', function (BackupService $service) {
    $type = $this->option('type') ?: 'database_dump';
    $this->info("Starting {$type} backup generation...");

    try {
        $backup = $service->createBackup($type, null, 'Automated CLI / scheduler backup');
        $this->info("Backup created successfully: {$backup->filename} ({$backup->formattedSize()})");
    } catch (Throwable $e) {
        $this->error("Backup creation failed: {$e->getMessage()}");

        return 1;
    }

    return 0;
})->purpose('Create an on-demand database backup');

Artisan::command('backup:prune', function (BackupService $service) {
    $this->info('Pruning outdated backups according to retention policy...');
    $count = $service->pruneOldBackups();
    $this->info("Pruning complete. {$count} outdated backup(s) removed.");
})->purpose('Prune expired backups according to retention settings');

Artisan::command('backup:check-schedule', function (BackupService $service) {
    $frequency = root_setting('backup_schedule_frequency', 'daily');
    if ($frequency === 'disabled') {
        return;
    }

    $time = root_setting('backup_schedule_time', '02:00');
    $now = Carbon::now();
    $currentTime = $now->format('H:i');

    if ($currentTime !== $time) {
        return;
    }

    if ($frequency === 'weekly' && $now->dayOfWeek !== Carbon::SUNDAY) {
        return;
    }

    // Avoid duplicate runs within the same minute
    $cacheKey = 'backup_schedule_last_run_'.$now->format('Y-m-d_H-i');
    if (Cache::has($cacheKey)) {
        return;
    }
    Cache::put($cacheKey, true, 120);

    $this->info("Triggering scheduled backup ({$frequency} at {$currentTime})...");
    try {
        $backup = $service->createBackup('database_dump', null, "Scheduled backup ({$frequency})");
        $this->info("Scheduled backup finished: {$backup->filename}");
    } catch (Throwable $e) {
        $this->error("Scheduled backup failed: {$e->getMessage()}");
    }
})->purpose('Evaluate backup schedule and trigger if current time matches');

Schedule::command('backup:check-schedule')->everyMinute();

Artisan::command('schedule:heartbeat', function () {
    \App\Services\SystemHealthService::recordSchedulerHeartbeat();
    $this->info('Scheduler heartbeat recorded.');
})->purpose('Record scheduler execution heartbeat timestamp');

Schedule::command('schedule:heartbeat')->everyMinute();
