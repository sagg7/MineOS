<?php

namespace App\Filament\Resources\ShiftIncidents\Pages;

use App\Filament\Resources\ShiftIncidents\ShiftIncidentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShiftIncidents extends ListRecords
{
    protected static string $resource = ShiftIncidentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
