<?php

namespace App\Filament\Resources\EquipmentConsumptions\Pages;

use App\Filament\Resources\EquipmentConsumptions\EquipmentConsumptionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEquipmentConsumptions extends ListRecords
{
    protected static string $resource = EquipmentConsumptionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
