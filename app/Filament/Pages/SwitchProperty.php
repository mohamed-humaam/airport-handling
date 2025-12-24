<?php

namespace App\Filament\Pages;

use App\Models\Central\Tenant;
use Filament\Pages\Page;

class SwitchProperty extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-home-modern';
    protected static string $view = 'filament.pages.switch-property';
    protected static ?string $title = 'Select Property';
    protected static ?string $slug = 'switch-property';

    public array $properties = [];

    public function mount(): void
    {
        $tenantId = session('tenant_id');

        if (! $tenantId) {
            $this->redirectRoute('filament.app.pages.switch-tenant');
            return;
        }

        $tenant = Tenant::query()->find($tenantId);

        if (! $tenant) {
            session()->forget(['tenant_id', 'property_id']);
            $this->redirectRoute('filament.app.pages.switch-tenant');
            return;
        }

        $this->properties = $tenant->properties()
            ->orderBy('properties.name')
            ->get(['properties.id', 'properties.name', 'properties.code'])
            ->toArray();
    }

    public function selectProperty(int $propertyId): void
    {
        session(['property_id' => $propertyId]);
        $this->redirectRoute('filament.app.pages.dashboard');
    }
}
