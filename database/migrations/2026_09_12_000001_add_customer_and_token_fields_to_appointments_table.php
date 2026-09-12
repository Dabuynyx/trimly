<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('booking_reference', 32)->nullable()->unique()->after('id');
            $table->string('token', 64)->nullable()->unique()->after('booking_reference');
        });

        // Backfill any existing records
        $appointments = DB::table('appointments')->whereNull('booking_reference')->get(['id']);
        foreach ($appointments as $apt) {
            DB::table('appointments')
                ->where('id', $apt->id)
                ->update([
                    'booking_reference' => 'TRM-' . strtoupper(Str::random(8)),
                    'token' => Str::random(40),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique(['booking_reference']);
            $table->dropUnique(['token']);
            $table->dropColumn(['booking_reference', 'token']);
        });
    }
};
