<?php

namespace App\Filament\Resources\AdvanceMeasurements\Pages;

use App\Filament\Resources\AdvanceMeasurements\AdvanceMeasurementResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAdvanceMeasurement extends EditRecord
{
    protected static string $resource = AdvanceMeasurementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
