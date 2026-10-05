<?php

namespace App\Policies;

use App\Models\User;

class PlatformAdminPolicy
{
    public function viewDashboard(User $user): bool
    {
        return $user->role === 'root';
    }

    public function manageClients(User $user): bool
    {
        return $user->role === 'root';
    }

    public function provisionClients(User $user): bool
    {
        return $user->role === 'root';
    }

    public function manageFeatures(User $user): bool
    {
        return $user->role === 'root';
    }

    public function viewPlatformAudit(User $user): bool
    {
        return $user->role === 'root';
    }

    public function viewSecurityCenter(User $user): bool
    {
        return $user->role === 'root' && $user->tenant_id === null;
    }

    public function viewSystemHealth(User $user): bool
    {
        return $user->role === 'root' && $user->tenant_id === null;
    }
}
