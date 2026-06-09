<?php

namespace App\Filament\Resources\ShiftFronts\Pages;

use App\Filament\Resources\ShiftFronts\ShiftFrontResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShiftFronts extends ListRecords
{
    protected static string $resource = ShiftFrontResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
