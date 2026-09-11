<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver");
        $database = config("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $driver !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                'CRITICAL SAFETY VIOLATION: Test suite must run strictly against SQLite in-memory (:memory:). '.
                "Detected connection: '{$connection}', driver: '{$driver}', database: '{$database}'. Aborting to prevent data loss."
            );
        }

        try {
            $liveDriver = DB::connection()->getDriverName();
            $liveDatabase = DB::connection()->getDatabaseName();

            if ($liveDriver !== 'sqlite' || $liveDatabase !== ':memory:') {
                throw new RuntimeException(
                    'CRITICAL SAFETY VIOLATION: Live database connection is not SQLite in-memory. '.
                    "Detected live driver: '{$liveDriver}', database: '{$liveDatabase}'. Aborting."
                );
            }
        } catch (RuntimeException $e) {
            throw $e;
        } catch (\Throwable) {
            // Live connection will be verified once established
        }

        // Automatic storage isolation for tests
        Storage::fake('local');
        Storage::fake('public');
    }
}
