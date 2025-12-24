<?php

namespace App\Filament\Resources\PropertyResource\Pages;

use App\Filament\Resources\PropertyResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProperty extends CreateRecord
{
    protected static string $resource = PropertyResource::class;

    protected function afterCreate(): void
    {
        $tenantLinks = $this->data['tenant_links'] ?? [];

        foreach ($tenantLinks as $link) {
            $this->record->tenants()->attach($link['tenant_id'], [
                'relationship_type' => $link['relationship_type'],
                'access_level' => $link['access_level'],
            ]);
        }
    }
}
