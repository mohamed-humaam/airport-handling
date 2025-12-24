<?php

namespace App\Policies;

use App\Models\Central\Tenant;
use App\Models\User;
use App\Enums\TenantRole;
use Illuminate\Auth\Access\HandlesAuthorization;

class TenantPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        // Allow accessing the tenant area even if user has 0 tenants
        // (otherwise they get stuck on first-time onboarding)
        return true;
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return $tenant->users()
            ->where('user_id', $user->id)
            ->exists();
    }

    public function create(User $user): bool
    {
        // Allow first tenant creation for onboarding
        $hasAnyTenant = $user->tenants()->wherePivot('active', true)->exists();

        if (! $hasAnyTenant) {
            return true;
        }

        // Optional: require owner for additional tenants
        return $user->tenants()
            ->wherePivot('active', true)
            ->wherePivot('role', TenantRole::Owner->value)
            ->exists();
    }

    public function update(User $user, Tenant $tenant): bool
    {
        $membership = $tenant->users()
            ->where('user_id', $user->id)
            ->wherePivot('active', true)
            ->first();

        if (! $membership) {
            return false;
        }

        return in_array($membership->pivot->role, [
            TenantRole::Owner->value,
            TenantRole::OpsManager->value,
        ], true);
    }

    public function delete(User $user, Tenant $tenant): bool
    {
        $membership = $tenant->users()
            ->where('user_id', $user->id)
            ->wherePivot('active', true)
            ->first();

        if (! $membership) {
            return false;
        }

        return $membership->pivot->role === TenantRole::Owner->value;
    }

    public function restore(User $user, Tenant $tenant): bool
    {
        return $this->delete($user, $tenant);
    }

    public function forceDelete(User $user, Tenant $tenant): bool
    {
        return $this->delete($user, $tenant);
    }

    public function manageUsers(User $user, Tenant $tenant): bool
    {
        $membership = $tenant->users()
            ->where('user_id', $user->id)
            ->wherePivot('active', true)
            ->first();

        if (! $membership) {
            return false;
        }

        return in_array($membership->pivot->role, [
            TenantRole::Owner->value,
            TenantRole::OpsManager->value,
        ], true);
    }
}
