<?php

namespace App\Filament\Resources\ShiftCrews\Pages;

use App\Filament\Resources\ShiftCrews\ShiftCrewResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShiftCrews extends ListRecords
{
    protected static string $resource = ShiftCrewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
