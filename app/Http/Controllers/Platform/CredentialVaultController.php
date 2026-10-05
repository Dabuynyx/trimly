<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\StaffAvailability;
use App\Models\Tenant;
use App\Models\User;
use App\Traits\Auditable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CredentialVaultController extends Controller
{
    use Auditable;

    public const OUTDATED_DAYS = 90;

    public const SENSITIVE_KEYS = [
        'password', 'passwords', 'hash', 'token', 'secret', 'session', 'remember_token', 'api_key', 'apikey', 'vault_secret',
    ];

    public function index(Request $request): View
    {
        $query = User::query()->with('tenant');

        // Apply search filter (name, email, or tenant name)
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('tenant', function (Builder $tq) use ($search) {
                      $tq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Apply role filter
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        // Apply account status filter (supports active, frozen/inactive)
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'frozen' || $request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // Apply tenant filter
        if ($request->filled('tenant_id')) {
            if ($request->tenant_id === 'root') {
                $query->whereNull('tenant_id');
            } else {
                $query->where('tenant_id', $request->tenant_id);
            }
        }

        // Apply credential status / type filter
        if ($request->filled('credential_status')) {
            $status = $request->credential_status;
            if ($status === 'missing') {
                $query->where(function (Builder $q) {
                    $q->whereNull('password')->orWhere('password', '');
                });
            } elseif ($status === 'vault_managed') {
                $query->where('credential_type', 'vault_managed');
            } elseif ($status === 'legacy_hash') {
                $query->where('credential_type', 'legacy_hash');
            } elseif ($status === 'configured') {
                $query->whereNotNull('password')->where('password', '!=', '');
            } elseif ($status === 'outdated') {
                $cutoff = Carbon::now()->subDays(self::OUTDATED_DAYS);
                $query->where(function (Builder $q) use ($cutoff) {
                    $q->where('password_changed_at', '<', $cutoff)
                      ->orWhere(function (Builder $sub) use ($cutoff) {
                          $sub->whereNull('password_changed_at')
                              ->where('created_at', '<', $cutoff);
                      });
                });
            }
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        // Fetch credential audit stats for the current page users
        $userIds = $users->pluck('id')->all();
        $userEmails = $users->pluck('email')->all();

        $auditData = $this->loadCredentialAuditData($userIds, $userEmails);

        // Decorate users with credential metadata
        foreach ($users as $user) {
            $this->decorateUserCredentialInfo($user, $auditData);
        }

        // Summary metrics across all accounts
        $metrics = $this->calculateMetrics();
        $tenants = Tenant::orderBy('name')->get(['id', 'name']);

        return view('platform.vault.index', [
            'users' => $users,
            'metrics' => $metrics,
            'tenants' => $tenants,
        ]);
    }

    public function show(User $user): View
    {
        $user->load('tenant');

        // Fetch credential audit logs for this specific user
        $auditLogs = AuditLog::query()
            ->with(['user', 'tenant'])
            ->where(function (Builder $q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere(function (Builder $sub) use ($user) {
                      $sub->where('auditable_type', User::class)
                          ->where('auditable_id', $user->id);
                  })
                  ->orWhere('metadata->email', $user->email);
            })
            ->where(function (Builder $q) {
                $q->where('category', 'authentication')
                  ->orWhere('category', 'user_management')
                  ->orWhere('category', 'security_events')
                  ->orWhere('event', 'like', '%password%')
                  ->orWhere('event', 'like', '%auth%')
                  ->orWhere('event', 'like', '%login%')
                  ->orWhere('event', 'like', '%credential%')
                  ->orWhere('event', 'like', '%account%')
                  ->orWhere('event', 'staff_created')
                  ->orWhere('event', 'staff_updated');
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        // Decorate user
        $auditData = $this->loadCredentialAuditData([$user->id], [$user->email]);
        $this->decorateUserCredentialInfo($user, $auditData);

        // Algorithm detection
        $algorithm = 'None (Missing)';
        if (! empty($user->password)) {
            if (str_starts_with($user->password, '$2y$') || str_starts_with($user->password, '$2a$') || str_starts_with($user->password, '$2b$')) {
                $algorithm = 'Bcrypt ($2y$)';
            } elseif (str_starts_with($user->password, '$argon2id$')) {
                $algorithm = 'Argon2id';
            } else {
                $algorithm = 'Hashed (Standard)';
            }
        }

        // Navigation route for credential management
        $managementUrl = $this->resolveManagementUrl($user);
        $activeSessionsCount = DB::table('sessions')->where('user_id', $user->id)->count();

        return view('platform.vault.show', [
            'account' => $user,
            'algorithm' => $algorithm,
            'auditLogs' => $auditLogs,
            'managementUrl' => $managementUrl,
            'activeSessionsCount' => $activeSessionsCount,
        ]);
    }

    public function reveal(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        if (! $actor || $actor->role !== 'root' || $actor->tenant_id !== null) {
            abort(403, 'Unauthorized.');
        }

        if ($user->credential_type !== 'vault_managed' || empty($user->vault_secret)) {
            return back()->withErrors([
                'reveal' => 'This account uses an irreversible legacy bcrypt hash. The password cannot be recovered. Please use the reset form to establish a vault-managed credential.',
            ]);
        }

        try {
            $plain = Crypt::decryptString($user->vault_secret);
        } catch (\Throwable $e) {
            return back()->withErrors([
                'reveal' => 'Failed to decrypt credential. The encryption key may have changed.',
            ]);
        }

        // Audit the access: NEVER include the decrypted password or encrypted ciphertext in metadata!
        $this->logAudit('credential_vault_password_revealed', $user, [
            'target_user_id' => $user->id,
            'target_name' => $user->name,
            'target_role' => $user->role,
            'target_tenant_id' => $user->tenant_id,
        ], 'security_events', 'high');

        session()->flash('revealed_user_id', $user->id);
        session()->flash('revealed_password', $plain);

        return back()->with('success', "Credential revealed for {$user->name}. This action has been recorded in the security audit log. The credential is only visible for this request.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        if (! $actor || $actor->role !== 'root' || $actor->tenant_id !== null) {
            abort(403, 'Unauthorized.');
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $newPassword = $validated['password'];

        $user->update([
            'password' => Hash::make($newPassword),
            'vault_secret' => Crypt::encryptString($newPassword),
            'credential_type' => 'vault_managed',
            'password_changed_at' => now(),
        ]);

        // Audit the reset: NEVER include the plaintext password or hash in metadata!
        $this->logAudit('credential_vault_password_reset', $user, [
            'target_user_id' => $user->id,
            'target_name' => $user->name,
            'target_role' => $user->role,
            'target_tenant_id' => $user->tenant_id,
        ], 'user_management', 'warning');

        return back()->with('success', "Password reset successfully for {$user->name}. The account is now Vault-managed.");
    }

    public function freeze(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $actor = $request->user();
        if (! $actor || $actor->role !== 'root' || $actor->tenant_id !== null) {
            abort(403, 'Unauthorized.');
        }

        if ($user->id === $actor->id) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'You cannot freeze your own authenticated account.'], 422);
            }
            return back()->withErrors(['error' => 'You cannot freeze your own authenticated account.']);
        }

        if (! $user->is_active) {
            return back()->with('info', "Account {$user->name} is already frozen.");
        }

        $user->update(['is_active' => false]);

        $this->logAudit('account_frozen', $user, [
            'target_user_id' => $user->id,
            'target_name' => $user->name,
            'target_email' => $user->email,
            'target_role' => $user->role,
            'target_tenant_id' => $user->tenant_id,
        ], 'user_management', 'warning');

        // Terminate any active sessions for the frozen user
        DB::table('sessions')->where('user_id', $user->id)->delete();

        return back()->with('success', "Account {$user->name} has been frozen. Authentication and access are blocked.");
    }

    public function unfreeze(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        if (! $actor || $actor->role !== 'root' || $actor->tenant_id !== null) {
            abort(403, 'Unauthorized.');
        }

        if ($user->is_active) {
            return back()->with('info', "Account {$user->name} is already active.");
        }

        $user->update(['is_active' => true]);

        $this->logAudit('account_unfrozen', $user, [
            'target_user_id' => $user->id,
            'target_name' => $user->name,
            'target_email' => $user->email,
            'target_role' => $user->role,
            'target_tenant_id' => $user->tenant_id,
        ], 'user_management', 'info');

        return back()->with('success', "Account {$user->name} has been unfrozen and active access restored.");
    }

    public function destroy(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $actor = $request->user();
        if (! $actor || $actor->role !== 'root' || $actor->tenant_id !== null) {
            abort(403, 'Unauthorized.');
        }

        if ($user->id === $actor->id) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'You cannot delete your own authenticated account.'], 422);
            }
            return back()->withErrors(['error' => 'You cannot delete your own authenticated account.']);
        }

        DB::transaction(function () use ($user) {
            // Log audit event before deletion so target metadata is immutably captured
            $this->logAudit('account_deleted', null, [
                'target_user_id' => $user->id,
                'target_name' => $user->name,
                'target_email' => $user->email,
                'target_role' => $user->role,
                'target_tenant_id' => $user->tenant_id,
            ], 'user_management', 'warning');

            // Terminate sessions
            DB::table('sessions')->where('user_id', $user->id)->delete();

            // Clean up staff availability records
            StaffAvailability::where('user_id', $user->id)->delete();

            // Permanent removal from users table (bypass soft delete)
            $user->forceDelete();
        });

        return redirect()->route('platform.vault.index')
            ->with('success', "Account {$user->name} ({$user->email}) was permanently deleted.");
    }

    private function calculateMetrics(): array
    {
        $total = User::count();
        $missing = User::whereNull('password')->orWhere('password', '')->count();
        $vaultManaged = User::where('credential_type', 'vault_managed')->count();
        $legacyHash = User::where('credential_type', 'legacy_hash')->count();

        $cutoff = Carbon::now()->subDays(self::OUTDATED_DAYS);
        $outdated = User::where('password_changed_at', '<', $cutoff)
            ->orWhere(function (Builder $q) use ($cutoff) {
                $q->whereNull('password_changed_at')->where('created_at', '<', $cutoff);
            })
            ->count();

        $totalAuditEvents = AuditLog::query()
            ->where(function (Builder $q) {
                $q->where('category', 'authentication')
                  ->orWhere('category', 'user_management')
                  ->orWhere('category', 'security_events')
                  ->orWhere('event', 'like', '%password%')
                  ->orWhere('event', 'like', '%auth%')
                  ->orWhere('event', 'like', '%login%')
                  ->orWhere('event', 'like', '%credential%')
                  ->orWhere('event', 'like', '%account%');
            })
            ->count();

        return [
            'total_accounts' => $total,
            'vault_managed' => $vaultManaged,
            'legacy_hash' => $legacyHash,
            'missing' => $missing,
            'outdated' => $outdated,
            'total_audit_events' => $totalAuditEvents,
        ];
    }

    private function loadCredentialAuditData(array $userIds, array $userEmails): Collection
    {
        if (empty($userIds) && empty($userEmails)) {
            return collect();
        }

        return AuditLog::query()
            ->where(function (Builder $q) use ($userIds, $userEmails) {
                $q->whereIn('user_id', $userIds)
                  ->orWhere(function (Builder $sub) use ($userIds) {
                      $sub->where('auditable_type', User::class)
                          ->whereIn('auditable_id', $userIds);
                  });

                foreach ($userEmails as $email) {
                    $q->orWhere('metadata->email', $email);
                }
            })
            ->where(function (Builder $q) {
                $q->where('category', 'authentication')
                  ->orWhere('category', 'user_management')
                  ->orWhere('category', 'security_events')
                  ->orWhere('event', 'like', '%password%')
                  ->orWhere('event', 'like', '%auth%')
                  ->orWhere('event', 'like', '%login%')
                  ->orWhere('event', 'like', '%credential%')
                  ->orWhere('event', 'like', '%account%')
                  ->orWhere('event', 'staff_created')
                  ->orWhere('event', 'staff_updated');
            })
            ->orderBy('created_at', 'desc')
            ->get();
    }

    private function decorateUserCredentialInfo(User $user, Collection $auditLogs): void
    {
        // 1. Password configured status
        $user->is_password_configured = ! empty($user->password);

        // 2. Filter logs for this specific user
        $userLogs = $auditLogs->filter(function ($log) use ($user) {
            if ($log->user_id === $user->id) {
                return true;
            }
            if ($log->auditable_type === User::class && $log->auditable_id === $user->id) {
                return true;
            }
            if (($log->metadata['email'] ?? null) === $user->email) {
                return true;
            }
            return false;
        });

        // 3. Credential event count
        $user->credential_events_count = $userLogs->count();

        // 4. Last password change: prefer dedicated password_changed_at column
        $user->last_password_change = $user->password_changed_at ?? $user->created_at;
        $user->last_password_change_source = $user->password_changed_at ? 'Recorded Change' : ($user->created_at ? 'Initial (Creation)' : null);

        // 5. Outdated status determination
        $referenceDate = $user->last_password_change ?? $user->created_at;
        $user->is_outdated = $referenceDate ? $referenceDate->lt(Carbon::now()->subDays(self::OUTDATED_DAYS)) : false;

        // 6. Navigation URL to existing management flow
        $user->management_url = $this->resolveManagementUrl($user);
    }

    public function resolveManagementUrl(User $user): ?string
    {
        if ($user->role === 'root') {
            return route('platform.account.index');
        }

        if ($user->role === 'manager' && $user->tenant_id) {
            return route('platform.clients.edit', $user->tenant_id);
        }

        if ($user->role === 'staff' && $user->tenant_id) {
            return route('platform.clients.show', $user->tenant_id);
        }

        return null;
    }

    public static function redact(array $metadata): array
    {
        return collect($metadata)
            ->reject(function ($value, $key) {
                $lower = strtolower((string) $key);
                foreach (self::SENSITIVE_KEYS as $sensitive) {
                    if (str_contains($lower, $sensitive)) {
                        return true;
                    }
                }
                return false;
            })
            ->map(function ($value) {
                if (is_array($value)) {
                    return self::redact($value);
                }
                return $value;
            })
            ->all();
    }
}
