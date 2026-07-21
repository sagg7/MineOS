<?php

namespace App\Filament\Resources\WarehouseConsumptionAllocations\Pages;

use App\Filament\Resources\WarehouseConsumptionAllocations\WarehouseConsumptionAllocationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWarehouseConsumptionAllocations extends ListRecords
{
    protected static string $resource = WarehouseConsumptionAllocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
