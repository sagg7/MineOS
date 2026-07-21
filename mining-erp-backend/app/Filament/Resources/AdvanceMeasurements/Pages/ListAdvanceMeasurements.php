<?php

namespace App\Filament\Resources\AdvanceMeasurements\Pages;

use App\Filament\Resources\AdvanceMeasurements\AdvanceMeasurementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAdvanceMeasurements extends ListRecords
{
    protected static string $resource = AdvanceMeasurementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
