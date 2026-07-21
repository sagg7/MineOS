<?php

namespace App\Filament\Resources\EquipmentConsumptions\Pages;

use App\Filament\Resources\EquipmentConsumptions\EquipmentConsumptionResource;
use App\Modules\Assets\Models\EquipmentConsumption;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEquipmentConsumption extends EditRecord
{
    protected static string $resource = EquipmentConsumptionResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        EquipmentConsumption::assertValidAllocations(
            (float) ($data['quantity'] ?? 0),
            $data['allocations'] ?? [],
        );

        return $data;
    }
}
