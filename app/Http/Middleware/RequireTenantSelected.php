<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequireTenantSelected
{
    public function handle(Request $request, Closure $next)
    {
        // Do NOT redirect Livewire / AJAX / JSON requests (blur, typing, etc.)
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

        $user = auth()->user();

        // Onboarding: user has no tenants yet → never force switch-tenant
        $hasAnyTenant = $user->tenants()->wherePivot('active', true)->exists();
        if (! $hasAnyTenant) {
            return $next($request);
        }

        // Normal behavior
        if (! session()->has('tenant_id')) {
            return redirect()->route('filament.app.pages.switch-tenant');
        }

        return $next($request);
    }
}
