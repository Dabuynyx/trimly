<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Migrate platform_admin users to root role
            \DB::table('users')
                ->where('platform_admin', true)
                ->update(['role' => 'root']);

            // Migrate owner and admin roles to manager
            \DB::table('users')
                ->whereIn('role', ['owner', 'admin'])
                ->update(['role' => 'manager']);

            // Drop platform_admin index
            $table->dropIndex(['platform_admin']);

            // Drop platform_admin column
            $table->dropColumn('platform_admin');

            // Update the role index: drop old composite index and recreate
            $table->dropIndex(['tenant_id', 'role']);

            $table->index(['tenant_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'role']);

            $table->boolean('platform_admin')->default(false)->after('is_active');
            $table->index('platform_admin');

            $table->index(['tenant_id', 'role']);

            // Reverse role migrations
            \DB::table('users')
                ->where('role', 'root')
                ->update(['role' => 'owner', 'platform_admin' => true]);

            \DB::table('users')
                ->where('role', 'manager')
                ->update(['role' => 'owner']);
        });
    }
};
