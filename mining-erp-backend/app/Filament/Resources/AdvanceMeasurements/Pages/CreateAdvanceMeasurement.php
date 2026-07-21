<?php

namespace App\Filament\Resources\AdvanceMeasurements\Pages;

use App\Filament\Resources\AdvanceMeasurements\AdvanceMeasurementResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAdvanceMeasurement extends CreateRecord
{
    protected static string $resource = AdvanceMeasurementResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['recorded_by'] = auth()->id();

        return $data;
    }
}
