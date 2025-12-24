<?php

namespace App\Filament\Resources\ArrivalJobResource\Pages;

use App\Filament\Resources\ArrivalJobResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;

class ListArrivalJobs extends ListRecords
{
    protected static string $resource = ArrivalJobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
