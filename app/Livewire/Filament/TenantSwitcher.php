<?php

namespace App\Livewire\Filament;

use Livewire\Component;

class TenantSwitcher extends Component
{
    public string $tenantId = '';

    public function mount(): void
    {
        $this->tenantId = (string) session('tenant_id', '');
    }

    public function updatedTenantId($value): void
    {
        if (! $value) return;

        session([
            'tenant_id' => (string) $value,
            'property_id' => null,
        ]);

        $this->redirectRoute('filament.app.pages.switch-property');
    }

    public function render()
    {
        $tenants = auth()->user()
            ->tenants()
            ->wherePivot('active', true)
            ->orderBy('name')
            ->get();

        return view('livewire.filament.tenant-switcher', compact('tenants'));
    }
}
