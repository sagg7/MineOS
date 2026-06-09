<?php

namespace App\Filament\Resources\ShiftValidations\Pages;

use App\Filament\Resources\ShiftValidations\ShiftValidationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShiftValidations extends ListRecords
{
    protected static string $resource = ShiftValidationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
