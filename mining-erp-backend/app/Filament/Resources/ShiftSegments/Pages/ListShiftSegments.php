<?php

namespace App\Filament\Resources\ShiftSegments\Pages;

use App\Filament\Resources\ShiftSegments\ShiftSegmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShiftSegments extends ListRecords
{
    protected static string $resource = ShiftSegmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
