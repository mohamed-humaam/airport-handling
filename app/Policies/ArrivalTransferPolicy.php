<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Tenant\ArrivalTransfer;
use App\Support\PropertyAccess;

class ArrivalTransferPolicy
{
    public function view(User $user, ArrivalTransfer $transfer): bool
    {
        return PropertyAccess::tenantCanAccessProperty(tenant('id'), (int) $transfer->job->property_id);
    }

    public function create(User $user): bool
    {
        return tenant() !== null && session()->has('property_id');
    }

    public function update(User $user, ArrivalTransfer $transfer): bool
    {
        return PropertyAccess::tenantCanEditProperty(tenant('id'), (int) $transfer->job->property_id);
    }
}
