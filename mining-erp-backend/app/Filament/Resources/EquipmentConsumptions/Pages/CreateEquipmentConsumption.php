<?php

namespace App\Filament\Resources\EquipmentConsumptions\Pages;

use App\Filament\Resources\EquipmentConsumptions\EquipmentConsumptionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEquipmentConsumption extends CreateRecord
{
    protected static string $resource = EquipmentConsumptionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
