<?php

namespace App\Filament\Resources\TenantResource\Pages;

use App\Enums\TenantRole;
use App\Filament\Resources\TenantResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;

    protected function afterCreate(): void
    {
        $tenant = $this->record;
        $user = Auth::user();

        $tenant->users()->syncWithoutDetaching([
            $user->id => [
                'role' => TenantRole::Owner->value,
                'active' => true,
            ],
        ]);

        session([
            'tenant_id' => (string) $tenant->id,
            'property_id' => null,
        ]);
    }

    protected function getRedirectUrl(): string
    {
        // Go to property onboarding
        return route('filament.app.pages.switch-property');
    }

//    protected function mutateFormDataBeforeCreate(array $data): array
//    {
//        $data['slug'] = $data['slug'] ?: \App\Models\Central\Tenant::makeSlugFromName($data['name'] ?? null);
//        return $data;
//    }
//
//    protected function mutateFormDataBeforeSave(array $data): array
//    {
//        $data['slug'] = $data['slug'] ?: \App\Models\Central\Tenant::makeSlugFromName($data['name'] ?? null);
//        return $data;
//    }
}
