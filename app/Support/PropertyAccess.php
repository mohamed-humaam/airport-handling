<?php

namespace App\Support;

use App\Models\PropertyTenant;

class PropertyAccess
{
    public static function tenantCanAccessProperty(string $tenantId, int $propertyId): bool
    {
        return PropertyTenant::query()
            ->where('tenant_id', $tenantId)
            ->where('property_id', $propertyId)
            ->exists();
    }

    public static function tenantCanEditProperty(string $tenantId, int $propertyId): bool
    {
        return PropertyTenant::query()
            ->where('tenant_id', $tenantId)
            ->where('property_id', $propertyId)
            ->whereIn('access_level', ['full', 'ops'])
            ->exists();
    }
}
