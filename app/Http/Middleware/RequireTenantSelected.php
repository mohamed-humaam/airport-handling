<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequireTenantSelected
{
    public function handle(Request $request, Closure $next)
    {
        // Allow Filament auth routes + switchers always
        if (
            $request->routeIs('filament.app.auth.*') ||
            $request->routeIs('filament.app.*.auth.*') ||
            $request->routeIs('filament.app.pages.switch-tenant') ||
            $request->routeIs('filament.app.pages.switch-property')
        ) {
            return $next($request);
        }

        if (! auth()->check()) {
            return $next($request);
        }

        $user = auth()->user();

        // ✅ ONBOARDING: user has no tenants yet → never redirect them to switch-tenant
        // Let them access TenantResource create/store freely.
        $hasAnyTenant = $user->tenants()->wherePivot('active', true)->exists();

        if (! $hasAnyTenant) {
            return $next($request);
        }

        // Normal behavior after onboarding
        if (! session()->has('tenant_id')) {
            return redirect()->route('filament.app.pages.switch-tenant');
        }

        return $next($request);
    }
}
