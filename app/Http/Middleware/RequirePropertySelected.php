<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Central\Tenant as CentralTenant;

class RequirePropertySelected
{
    public function handle(Request $request, Closure $next)
    {
        // Do NOT redirect Livewire / AJAX / JSON requests
        if (
            $request->routeIs('livewire.*') ||
            $request->is('livewire/*') ||
            $request->expectsJson() ||
            $request->ajax()
        ) {
            return $next($request);
        }

        // Allow Filament auth + switchers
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

        // If tenant isn't selected, let RequireTenantSelected handle redirect
        if (! session()->has('tenant_id')) {
            return $next($request);
        }

        // If the selected tenant has zero properties, don't force switch-property
        // (let them create the first property)
        $tenant = tenant();
        if ($tenant) {
            $hasAnyProperty = CentralTenant::query()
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
