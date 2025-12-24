<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Tenant\ArrivalJob;
use App\Support\PropertyAccess;

class ArrivalJobPolicy
{
    public function viewAny(User $user): bool
    {
        return tenant() !== null && session()->has('property_id');
    }

    public function view(User $user, ArrivalJob $job): bool
    {
        return tenant() !== null
            && PropertyAccess::tenantCanAccessProperty(tenant('id'), (int) $job->property_id);
    }

    public function create(User $user): bool
    {
        return tenant() !== null && session()->has('property_id');
    }

    public function update(User $user, ArrivalJob $job): bool
    {
        return tenant() !== null
            && PropertyAccess::tenantCanEditProperty(tenant('id'), (int) $job->property_id);
    }

    public function delete(User $user, ArrivalJob $job): bool
    {
        return $this->update($user, $job);
    }
}
