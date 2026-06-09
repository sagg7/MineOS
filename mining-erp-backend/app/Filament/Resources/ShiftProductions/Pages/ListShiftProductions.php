<?php

namespace App\Filament\Resources\ShiftProductions\Pages;

use App\Filament\Resources\ShiftProductions\ShiftProductionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShiftProductions extends ListRecords
{
    protected static string $resource = ShiftProductionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
