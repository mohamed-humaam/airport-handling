<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequirePropertySelected
{
    public function handle(Request $request, Closure $next)
    {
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

        // If tenant isn't selected/initialized, don't block here
        // (RequireTenantSelected handles that)
        if (! session()->has('tenant_id')) {
            return $next($request);
        }

        // ✅ ONBOARDING: if tenant exists but has no properties yet,
        // don’t bounce them around—let them access PropertyResource create.
        // (We only enforce property selection AFTER at least one property exists.)
        $tenant = tenant(); // stancl tenant() helper

        if ($tenant) {
            $hasAnyProperty = \App\Models\Central\Tenant::query()
                ->whereKey($tenant->id)
                ->first()?->properties()
                ->exists() ?? false;

            if (! $hasAnyProperty) {
                return $next($request);
            }
        }

        if (! session()->has('property_id')) {
            return redirect()->route('filament.app.pages.switch-property');
        }

        return $next($request);
    }
}
