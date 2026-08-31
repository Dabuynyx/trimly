<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'root';
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return $user->role === 'root';
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $user->role === 'root';
    }

    public function delete(User $user, Tenant $tenant): bool
    {
        return $user->role === 'root';
    }
}
