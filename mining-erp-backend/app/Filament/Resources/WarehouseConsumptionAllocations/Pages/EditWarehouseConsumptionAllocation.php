<?php

namespace App\Filament\Resources\WarehouseConsumptionAllocations\Pages;

use App\Filament\Resources\WarehouseConsumptionAllocations\WarehouseConsumptionAllocationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWarehouseConsumptionAllocation extends EditRecord
{
    protected static string $resource = WarehouseConsumptionAllocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
