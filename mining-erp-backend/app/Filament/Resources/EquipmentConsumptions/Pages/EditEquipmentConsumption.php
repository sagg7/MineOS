<?php

namespace App\Filament\Resources\EquipmentConsumptions\Pages;

use App\Filament\Resources\EquipmentConsumptions\EquipmentConsumptionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEquipmentConsumption extends EditRecord
{
    protected static string $resource = EquipmentConsumptionResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
