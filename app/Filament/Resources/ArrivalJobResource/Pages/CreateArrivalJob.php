<?php

namespace App\Filament\Resources\ArrivalJobResource\Pages;

use App\Filament\Resources\ArrivalJobResource;
use Filament\Resources\Pages\CreateRecord;

class CreateArrivalJob extends CreateRecord
{
    protected static string $resource = ArrivalJobResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // enforce tenant context rules
        $data['property_id'] = $data['property_id'] ?? session('property_id');

        // Optional (recommended) if you have tenant_id in tenant arrival_jobs table:
        // $data['tenant_id'] = $data['tenant_id'] ?? tenant('id');

        return $data;
    }

    protected function afterCreate(): void
    {
        // Keep selected property in session for smoother workflow
        if (! empty($this->record->property_id)) {
            session(['property_id' => $this->record->property_id]);
        }
    }
}
