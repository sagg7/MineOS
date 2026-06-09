<?php

namespace App\Filament\Resources\ShiftIncidentCategories\Pages;

use App\Filament\Resources\ShiftIncidentCategories\ShiftIncidentCategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShiftIncidentCategory extends EditRecord
{
    protected static string $resource = ShiftIncidentCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
