<?php

namespace App\Providers;

use App\Models\Central\Tenant;
use App\Models\Property;
use App\Models\Tenant\ArrivalJob;
use App\Models\Tenant\ArrivalTransfer;
use App\Policies\ArrivalJobPolicy;
use App\Policies\ArrivalTransferPolicy;
use App\Policies\PropertyPolicy;
use App\Policies\TenantPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        ArrivalJob::class => ArrivalJobPolicy::class,
        ArrivalTransfer::class => ArrivalTransferPolicy::class,
        Tenant::class => TenantPolicy::class,
        Property::class => PropertyPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();
    }
}
