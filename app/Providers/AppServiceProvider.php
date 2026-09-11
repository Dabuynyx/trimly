<?php

namespace App\Providers;

use Illuminate\Database\Console\Migrations\FreshCommand;
use Illuminate\Database\Console\Migrations\RefreshCommand;
use Illuminate\Database\Console\Migrations\ResetCommand;
use Illuminate\Database\Console\WipeCommand;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $isSafeInMemoryTesting = $this->app->environment('testing')
            && config('database.default') === 'sqlite'
            && config('database.connections.sqlite.database') === ':memory:';

        // Destructive database command shield:
        // Prohibit wipe and fresh/refresh/reset migrations unless running within safe in-memory SQLite testing.
        // No environment-variable bypasses permitted (fails closed).
        if (! $isSafeInMemoryTesting) {
            FreshCommand::prohibit(true);
            RefreshCommand::prohibit(true);
            ResetCommand::prohibit(true);
            WipeCommand::prohibit(true);
        }

        // Register queue worker heartbeat hook
        \Illuminate\Support\Facades\Queue::looping(function () {
            try {
                \App\Services\SystemHealthService::recordWorkerHeartbeat();
            } catch (\Throwable) {
                // Ignore failure
            }
        });
    }
}
