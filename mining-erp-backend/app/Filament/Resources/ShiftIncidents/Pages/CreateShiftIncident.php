<?php

namespace App\Filament\Resources\ShiftIncidents\Pages;

use App\Filament\Resources\ShiftIncidents\ShiftIncidentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateShiftIncident extends CreateRecord
{
    protected static string $resource = ShiftIncidentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
