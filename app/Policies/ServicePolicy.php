<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;

class ServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tenant_id !== null && in_array($user->role, ['manager', 'staff'], true);
    }

    public function view(User $user, Service $service): bool
    {
        return (int) $user->tenant_id === (int) $service->tenant_id && in_array($user->role, ['manager', 'staff'], true);
    }

    public function create(User $user): bool
    {
        return $user->tenant_id !== null && in_array($user->role, ['manager'], true);
    }

    public function update(User $user, Service $service): bool
    {
        return (int) $user->tenant_id === (int) $service->tenant_id && in_array($user->role, ['manager'], true);
    }

    public function delete(User $user, Service $service): bool
    {
        return (int) $user->tenant_id === (int) $service->tenant_id && in_array($user->role, ['manager'], true);
    }

    public function toggle(User $user, Service $service): bool
    {
        return (int) $user->tenant_id === (int) $service->tenant_id && in_array($user->role, ['manager'], true);
    }

    public function restore(User $user, Service $service): bool
    {
        return (int) $user->tenant_id === (int) $service->tenant_id && in_array($user->role, ['manager'], true);
    }
}
