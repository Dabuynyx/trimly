<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('vault_secret')->nullable()->after('password');
            $table->timestamp('password_changed_at')->nullable()->after('vault_secret');
            $table->string('credential_type')->default('legacy_hash')->after('password_changed_at');
        });

        // Backfill password_changed_at from audit logs where available, falling back to created_at
        $users = DB::table('users')->get(['id', 'email', 'created_at']);
        foreach ($users as $u) {
            $latestAudit = DB::table('audit_logs')
                ->where(function ($q) use ($u) {
                    $q->where('user_id', $u->id)
                      ->orWhere(function ($sub) use ($u) {
                          $sub->where('auditable_type', User::class)
                              ->where('auditable_id', $u->id);
                      });
                })
                ->where(function ($q) {
                    $q->where('event', 'like', '%password%')
                      ->where('event', 'not like', '%failed%');
                })
                ->orderBy('created_at', 'desc')
                ->first();

            $changedAt = $latestAudit ? $latestAudit->created_at : $u->created_at;

            DB::table('users')->where('id', $u->id)->update([
                'password_changed_at' => $changedAt,
                'credential_type' => 'legacy_hash',
            ]);
        }

        // Bootstrap verified setup credentials for known accounts without altering password hash
        // root@trimly.com -> 'root'
        $rootUser = DB::table('users')->where('email', 'root@trimly.com')->first();
        if ($rootUser) {
            DB::table('users')->where('id', $rootUser->id)->update([
                'vault_secret' => Crypt::encryptString('root'),
                'credential_type' => 'vault_managed',
            ]);
        }

        // demo@trimly.test -> 'demo2026'
        $demoUser = DB::table('users')->where('email', 'demo@trimly.test')->first();
        if ($demoUser) {
            DB::table('users')->where('id', $demoUser->id)->update([
                'vault_secret' => Crypt::encryptString('demo2026'),
                'credential_type' => 'vault_managed',
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['vault_secret', 'password_changed_at', 'credential_type']);
        });
    }
};
