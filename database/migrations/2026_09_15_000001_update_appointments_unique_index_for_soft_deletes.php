<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE appointments DROP CONSTRAINT IF EXISTS appointments_tenant_id_staff_id_date_start_time_unique');
        } elseif (DB::getDriverName() !== 'sqlite') {
            Schema::table('appointments', function (Blueprint $table) {
                $table->dropUnique(['tenant_id', 'staff_id', 'date', 'start_time']);
            });
        }

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS appointments_active_slot_unique ON appointments (tenant_id, staff_id, date, start_time) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS appointments_active_slot_unique');

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('appointments', function (Blueprint $table) {
                $table->unique(['tenant_id', 'staff_id', 'date', 'start_time']);
            });
        }
    }
};
