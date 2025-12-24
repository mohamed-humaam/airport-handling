<?php

namespace App\Livewire\Filament;

use App\Models\Property;
use App\Models\PropertyTenant;
use Livewire\Component;

class PropertySwitcher extends Component
{
    public ?int $propertyId = null;

    public function mount(): void
    {
        $this->propertyId = session('property_id');
    }

    public function updatedPropertyId($value): void
    {
        if (! $value) return;

        $allowed = PropertyTenant::query()
            ->where('tenant_id', tenant('id'))
            ->where('property_id', (int) $value)
            ->exists();

        if (! $allowed) return;

        session(['property_id' => (int) $value]);

        $this->redirect(request()->header('Referer') ?? route('filament.app.pages.dashboard'));
    }

    public function render()
    {
        $propertyIds = PropertyTenant::query()
            ->where('tenant_id', tenant('id'))
            ->pluck('property_id');

        $properties = Property::query()
            ->whereIn('id', $propertyIds)
            ->orderBy('name')
            ->get();

        return view('livewire.filament.property-switcher', compact('properties'));
    }
}
