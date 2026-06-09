<?php

namespace App\Filament\Resources\ShiftIncidents\Pages;

use App\Filament\Resources\ShiftIncidents\ShiftIncidentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShiftIncident extends EditRecord
{
    protected static string $resource = ShiftIncidentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
