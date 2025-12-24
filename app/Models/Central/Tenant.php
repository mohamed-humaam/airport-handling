<?php

namespace App\Models\Central;

use App\Models\Property;
use App\Models\PropertyTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

    /**
     * Default slug from name: "Follow Me to Maldives" -> "follow-me-to-maldives"
     */
    public static function makeSlugFromName(?string $name): string
    {
        return Str::slug($name ?? '');
    }

    /**
     * Optional acronym helper: "Follow Me to Maldives" -> "fmtm"
     */
    public static function makeAcronymSlugFromName(?string $name): string
    {
        $words = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);

        $acronym = collect($words)
            ->map(fn ($w) => Str::substr($w, 0, 1))
            ->implode('');

        return Str::lower($acronym);
    }

    protected static function booted(): void
    {
        // Auto-generate slug if missing
        static::saving(function (Tenant $tenant) {
            if (blank($tenant->slug) && filled($tenant->name)) {
                $tenant->slug = static::makeSlugFromName($tenant->name);
            }
        });

        // Your existing saved() hook for data column
        static::saved(function (Tenant $tenant) {
            $currentData = is_array($tenant->data) ? $tenant->data : [];

            $updatedData = array_merge($currentData, [
                'name'     => $tenant->name,
                'slug'     => $tenant->slug,
                'type'     => $tenant->type,
                'timezone' => $tenant->timezone,
                'active'   => $tenant->active,
            ]);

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
