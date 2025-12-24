<?php

namespace App\Filament\Resources\ArrivalJobResource\Pages;

use App\Filament\Resources\ArrivalJobResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditArrivalJob extends EditRecord
{
    protected static string $resource = ArrivalJobResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Always keep property_id valid (in case user came without session)
        $data['property_id'] = $data['property_id'] ?? session('property_id') ?? $this->record->property_id;

        // Optional if you have tenant_id:
        // $data['tenant_id'] = $data['tenant_id'] ?? $this->record->tenant_id ?? tenant('id');

        return $data;
    }

    protected function afterSave(): void
    {
        if (! empty($this->record->property_id)) {
            session(['property_id' => $this->record->property_id]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
