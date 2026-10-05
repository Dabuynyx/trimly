<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        \DB::table('audit_logs')->whereNull('category')->update(['category' => 'data_changes']);
        \DB::table('audit_logs')->where('category', '')->update(['category' => 'data_changes']);

        if (config('database.default') === 'pgsql') {
            \DB::statement('ALTER TABLE audit_logs ALTER COLUMN category SET DEFAULT \'data_changes\'');
            \DB::statement('ALTER TABLE audit_logs ALTER COLUMN category SET NOT NULL');
        } else {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->string('category')->nullable(false)->default('data_changes')->change();
            });
        }
    }

    public function down(): void
    {
        if (config('database.default') === 'pgsql') {
            \DB::statement('ALTER TABLE audit_logs ALTER COLUMN category DROP NOT NULL');
            \DB::statement('ALTER TABLE audit_logs ALTER COLUMN category DROP DEFAULT');
        } else {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->string('category')->nullable()->default(null)->change();
            });
        }
    }
};