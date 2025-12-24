<?php

namespace App\Filament\Resources\PropertyResource\Pages;

use App\Filament\Resources\PropertyResource;
use Filament\Resources\Pages\EditRecord;

class EditProperty extends EditRecord
{
    protected static string $resource = PropertyResource::class;

    protected function afterSave(): void
    {
        $property = $this->record;

        $links = $this->data['tenant_links'] ?? [];

        $sync = [];
        foreach ($links as $row) {
            if (empty($row['tenant_id'])) {
                continue;
            }

            $sync[$row['tenant_id']] = [
                'relationship_type' => $row['relationship_type'] ?? 'agency',
                'access_level'      => $row['access_level'] ?? 'ops',
            ];
        }

        if (! empty($sync)) {
            // Replace existing links with current form state
            $property->tenants()->sync($sync);
            return;
        }

        // ✅ If none selected, ensure at least the selected tenant remains linked
        $selectedTenantId = session('tenant_id');
        if ($selectedTenantId) {
            $property->tenants()->syncWithoutDetaching([
                $selectedTenantId => [
                    'relationship_type' => 'owner',
                    'access_level'      => 'full',
                ],
            ]);
        }
    }
}
