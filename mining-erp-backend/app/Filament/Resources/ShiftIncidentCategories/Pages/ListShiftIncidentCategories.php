<?php

namespace App\Filament\Resources\ShiftIncidentCategories\Pages;

use App\Filament\Resources\ShiftIncidentCategories\ShiftIncidentCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShiftIncidentCategories extends ListRecords
{
    protected static string $resource = ShiftIncidentCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
