<?php

namespace App\Models;

use App\Models\Central\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Property extends Model
{
    protected $fillable = ['name', 'code', 'logo', 'paging_board'];

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'property_tenant')
            ->using(PropertyTenant::class)
            ->withPivot(['relationship_type', 'access_level'])
            ->withTimestamps();
    }
}
