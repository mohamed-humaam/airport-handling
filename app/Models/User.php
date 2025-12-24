<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Filament\Panel;
use App\Enums\TenantRole;
use App\Models\Central\TenantUser;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(\App\Models\Central\Tenant::class, 'tenant_user')
            ->withPivot(['role', 'active'])
            ->withTimestamps();
    }

    public function tenantUsers(): HasMany
    {
        return $this->hasMany(TenantUser::class);
    }

    /**
     * Convenience: properties accessible through user's tenant memberships.
     * (Central query only; when in tenant context, use tenant('id') for filtering.)
     */
    public function accessibleProperties(): \Illuminate\Database\Eloquent\Builder
    {
        return Property::query()
            ->whereIn('id', function ($q) {
                $q->select('property_id')
                    ->from('property_tenant')
                    ->whereIn('tenant_id', function ($qq) {
                        $qq->select('tenant_id')
                            ->from('tenant_user')
                            ->where('user_id', $this->id)
                            ->where('active', true);
                    });
            });
    }

    public function roleInTenant(string $tenantId): ?string
    {
        $row = $this->tenants()
            ->where('tenants.id', $tenantId)
            ->first();

        return $row?->pivot?->role;
    }

    /**
     * Check if user is owner in any tenant
     */
    public function isOwnerInAnyTenant(): bool
    {
        return $this->tenants()
            ->wherePivot('active', true)
            ->wherePivot('role', TenantRole::Owner->value)
            ->exists();
    }

    /**
     * Check if user is owner or ops manager in any tenant
     */
    public function canManageTenants(): bool
    {
        return $this->tenants()
            ->wherePivot('active', true)
            ->wherePivotIn('role', [
                TenantRole::Owner->value,
                TenantRole::OpsManager->value
            ])
            ->exists();
    }

    /**
     * Get user's role in a specific tenant
     */
    public function getRoleInTenant($tenantId): ?string
    {
        $tenant = $this->tenants()
            ->where('tenants.id', $tenantId)
            ->wherePivot('active', true)
            ->first();

        return $tenant?->pivot->role;
    }

    /**
     * Check if user has specific role in a tenant
     */
    public function hasRoleInTenant($tenantId, string|array $roles): bool
    {
        $userRole = $this->getRoleInTenant($tenantId);

        if (!$userRole) {
            return false;
        }

        $roles = is_array($roles) ? $roles : [$roles];
        return in_array($userRole, $roles);
    }

//    public function canAccessPanel(Panel $panel): bool
//    {
//        return true;
//    }
}
