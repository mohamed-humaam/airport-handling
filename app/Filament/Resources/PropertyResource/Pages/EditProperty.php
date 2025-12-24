<?php

namespace App\Filament\Resources\PropertyResource\Pages;

use App\Filament\Resources\PropertyResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProperty extends EditRecord
{
    protected static string $resource = PropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load existing tenant relationships
        $data['tenant_links'] = $this->record->tenants->map(fn ($tenant) => [
            'tenant_id' => $tenant->id,
            'relationship_type' => $tenant->pivot->relationship_type,
            'access_level' => $tenant->pivot->access_level,
        ])->toArray();

        return $data;
    }

    protected function afterSave(): void
    {
        $tenantLinks = $this->data['tenant_links'] ?? [];

        // Sync tenant relationships
        $syncData = [];
        foreach ($tenantLinks as $link) {
            $syncData[$link['tenant_id']] = [
                'relationship_type' => $link['relationship_type'],
                'access_level' => $link['access_level'],
            ];
        }

        $this->record->tenants()->sync($syncData);
    }
}
