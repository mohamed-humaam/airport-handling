<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class PropertyTenant extends Pivot
{
    protected $table = 'property_tenant';

    protected $fillable = [
        'property_id',
        'tenant_id',
        'relationship_type', // owner | agency | partner
        'access_level',      // full | ops | view
    ];
}
