<?php

namespace App\Filament\Resources\PropertyResource\Pages;

use App\Filament\Resources\PropertyResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProperty extends CreateRecord
{
    protected static string $resource = PropertyResource::class;

    protected function afterCreate(): void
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
            $property->tenants()->syncWithoutDetaching($sync);
        }

        // ✅ Auto-link to selected tenant if none selected
        $selectedTenantId = session('tenant_id');
        if ($selectedTenantId && empty($sync)) {
            $property->tenants()->syncWithoutDetaching([
                $selectedTenantId => [
                    'relationship_type' => 'owner',
                    'access_level'      => 'full',
                ],
            ]);
        }
    }
}
