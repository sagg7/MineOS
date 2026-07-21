<?php

namespace App\Filament\Resources\EquipmentConsumptions\Pages;

use App\Filament\Resources\EquipmentConsumptions\EquipmentConsumptionResource;
use App\Modules\Assets\Models\EquipmentConsumption;
use Filament\Resources\Pages\CreateRecord;

class CreateEquipmentConsumption extends CreateRecord
{
    protected static string $resource = EquipmentConsumptionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        EquipmentConsumption::assertValidAllocations(
            (float) ($data['quantity'] ?? 0),
            $data['allocations'] ?? [],
        );

        $data['created_by'] = auth()->id();

        return $data;
    }
}
