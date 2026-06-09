<?php

namespace App\Filament\Resources\ShiftEvidences\Pages;

use App\Filament\Resources\ShiftEvidences\ShiftEvidenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShiftEvidences extends ListRecords
{
    protected static string $resource = ShiftEvidenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
