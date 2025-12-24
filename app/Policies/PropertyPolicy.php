<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;
use App\Enums\TenantRole;
use App\Enums\PropertyAccessLevel;
use App\Enums\PropertyRelationshipType;
use Illuminate\Auth\Access\HandlesAuthorization;

class PropertyPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any properties.
     */
    public function viewAny(User $user): bool
    {
        // Users can view properties if they have tenant access
//        return $user->tenants()->wherePivot('active', true)->exists();
        return true;
    }

    /**
     * Determine whether the user can view the property.
     */
    public function view(User $user, Property $property): bool
    {
        // All roles can view if they have any access level (full, ops, view)
        return $this->hasAccessThroughTenant($user, $property, [
            PropertyAccessLevel::Full->value,
            PropertyAccessLevel::Ops->value,
            PropertyAccessLevel::View->value
        ]);
    }

    /**
     * Determine whether the user can create properties.
     */
    public function create(User $user): bool
    {
        // Only owner or ops_manager in at least one tenant can create properties
        return $user->tenants()
            ->wherePivot('active', true)
            ->wherePivotIn('role', [
                TenantRole::Owner->value,
                TenantRole::OpsManager->value
            ])
            ->exists();
    }

    /**
     * Determine whether the user can update the property.
     */
    public function update(User $user, Property $property): bool
    {
        // Viewer role: NO update access regardless of property access level
        // Ops Agent role: CAN update if access level is 'full' or 'ops'
        // Ops Manager role: CAN update if access level is 'full' or 'ops'
        // Owner role: CAN update with any access level

        $userTenantIds = $user->tenants()
            ->wherePivot('active', true)
            ->pluck('tenants.id');

        if ($userTenantIds->isEmpty()) {
            return false;
        }

        // Get property-tenant relationships for user's tenants
        $propertyTenants = $property->tenants()
            ->whereIn('tenant_id', $userTenantIds)
            ->get();

        foreach ($propertyTenants as $tenant) {
            $userRole = $user->getRoleInTenant($tenant->id);
            $accessLevel = $tenant->pivot->access_level;

            // Owner can update with any access level
            if ($userRole === TenantRole::Owner->value) {
                return true;
            }

            // Ops Manager and Ops Agent can update with 'full' or 'ops' access
            if (in_array($userRole, [TenantRole::OpsManager->value, TenantRole::OpsAgent->value])) {
                if (in_array($accessLevel, [PropertyAccessLevel::Full->value, PropertyAccessLevel::Ops->value])) {
                    return true;
                }
            }

            // Viewer cannot update (already handled by not being in the above conditions)
        }

        return false;
    }

    /**
     * Determine whether the user can delete the property.
     */
    public function delete(User $user, Property $property): bool
    {
        // ONLY Owner role can delete properties
        // Must have 'owner' relationship type with the property
        // Access level must be 'full'

        $userTenantIds = $user->tenants()
            ->wherePivot('active', true)
            ->wherePivot('role', TenantRole::Owner->value) // Only owners
            ->pluck('tenants.id');

        if ($userTenantIds->isEmpty()) {
            return false;
        }

        return $property->tenants()
            ->whereIn('tenant_id', $userTenantIds)
            ->wherePivot('relationship_type', PropertyRelationshipType::Owner->value)
            ->wherePivot('access_level', PropertyAccessLevel::Full->value)
            ->exists();
    }

    /**
     * Determine whether the user can restore the property.
     */
    public function restore(User $user, Property $property): bool
    {
        return $this->delete($user, $property);
    }

    /**
     * Determine whether the user can permanently delete the property.
     */
    public function forceDelete(User $user, Property $property): bool
    {
        return $this->delete($user, $property);
    }

    /**
     * Check if user has access to property through any tenant.
     */
    protected function hasAccessThroughTenant(
        User $user,
        Property $property,
        array $accessLevels = null
    ): bool {
        // Default to all access levels if none specified
        $accessLevels = $accessLevels ?? [
            PropertyAccessLevel::Full->value,
            PropertyAccessLevel::Ops->value,
            PropertyAccessLevel::View->value
        ];

        // Get all tenant IDs the user belongs to (with active membership)
        $userTenantIds = $user->tenants()
            ->wherePivot('active', true)
            ->pluck('tenants.id');

        if ($userTenantIds->isEmpty()) {
            return false;
        }

        // Check if any of user's tenants have access to this property
        return $property->tenants()
            ->whereIn('tenant_id', $userTenantIds)
            ->wherePivotIn('access_level', $accessLevels)
            ->exists();
    }

    /**
     * Determine whether the user can manage tenant access for the property.
     * This controls who can add/remove tenants from the property.
     */
    public function manageTenantAccess(User $user, Property $property): bool
    {
        // Viewer role: NO access to manage tenants
        // Ops Agent role: NO access to manage tenants
        // Ops Manager role: CAN manage if 'owner' relationship type
        // Owner role: CAN manage if 'owner' relationship type

        $userTenantIds = $user->tenants()
            ->wherePivot('active', true)
            ->wherePivotIn('role', [
                TenantRole::Owner->value,
                TenantRole::OpsManager->value
            ])
            ->pluck('tenants.id');

        if ($userTenantIds->isEmpty()) {
            return false;
        }

        return $property->tenants()
            ->whereIn('tenant_id', $userTenantIds)
            ->wherePivot('relationship_type', PropertyRelationshipType::Owner->value)
            ->exists();
    }
}
