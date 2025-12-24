<?php

namespace App\Filament\Pages;

use App\Models\Central\Tenant;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class SwitchTenant extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static string $view = 'filament.pages.switch-tenant';
    protected static ?string $title = 'Select Organization';
    protected static ?string $slug = 'switch-tenant';

    public array $tenants = [];
    public bool $canCreateTenant = false;

    public function mount(): void
    {
        $user = Auth::user();

        $this->tenants = $user->tenants()
            ->wherePivot('active', true)
            ->orderBy('tenants.name')
            ->get(['tenants.id', 'tenants.name', 'tenants.slug'])
            ->toArray();

        $this->canCreateTenant = $user->can('create', Tenant::class);
    }

    public function selectTenant(string $tenantId): void
    {
        session([
            'tenant_id' => $tenantId,
            'property_id' => null,
        ]);

        $this->redirectRoute('filament.app.pages.switch-property');
    }

    public function goCreateTenant(): void
    {
        // TenantResource create route:
        $this->redirect('/app/tenants/create');
    }
}
