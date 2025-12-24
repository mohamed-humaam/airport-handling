<?php

namespace App\Models\Central;

use App\Models\Property;
use App\Models\PropertyTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant
{
    use HasDomains;

    protected $fillable = [
        'id',
        'name',
        'slug',
        'type',
        'timezone',
        'active',
        'data',
    ];

    protected $casts = [
        'data' => 'array',
        'active' => 'boolean',
    ];

    /**
     * Tell Stancl which columns exist physically on the table
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'slug',
            'type',
            'timezone',
            'active',
        ];
    }

    protected static function booted(): void
    {
        // After save completes, update the data field with a direct query
        static::saved(function (Tenant $tenant) {
            $currentData = is_array($tenant->data) ? $tenant->data : [];

            $updatedData = array_merge($currentData, [
                'name'     => $tenant->name,
                'slug'     => $tenant->slug,
                'type'     => $tenant->type,
                'timezone' => $tenant->timezone,
                'active'   => $tenant->active,
            ]);

            // Use raw query to avoid triggering save again
            DB::table('tenants')
                ->where('id', $tenant->id)
                ->update(['data' => json_encode($updatedData)]);
        });
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tenant_user')
            ->withPivot(['role', 'active'])
            ->withTimestamps();
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TenantUser::class, 'tenant_id');
    }

    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'property_tenant')
            ->using(PropertyTenant::class)
            ->withPivot(['relationship_type', 'access_level'])
            ->withTimestamps();
    }
}
