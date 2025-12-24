<?php

namespace App\Http\Middleware;

use App\Models\Central\Tenant;
use Closure;
use Illuminate\Http\Request;

class InitializeTenancyFromSession
{
    public function handle(Request $request, Closure $next)
    {
        if (tenant()) {
            return $next($request);
        }

        $tenantId = session('tenant_id') ?? session('session_tenant_id');

        if (! $tenantId) {
            return $next($request);
        }

        // normalize
        session()->put('tenant_id', $tenantId);

        // IMPORTANT: central model lookup
        $tenant = Tenant::query()->whereKey($tenantId)->first();

        if (! $tenant) {
            session()->forget(['tenant_id', 'session_tenant_id', 'property_id']);
            return $next($request);
        }

        tenancy()->initialize($tenant);

        return $next($request);
    }
}
