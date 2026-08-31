<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->role === 'root') {
            return true;
        }

        return $user->tenant_id !== null && in_array($user->role, ['manager'], true);
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        if ($user->role === 'root') {
            return true;
        }

        return (int) $user->tenant_id === (int) $auditLog->tenant_id;
    }
}
