<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('severity')->default('info')->after('category');
            $table->index(['tenant_id', 'severity']);
            $table->index(['severity', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'severity']);
            $table->dropIndex(['severity', 'created_at']);
            $table->dropColumn('severity');
        });
    }
};
