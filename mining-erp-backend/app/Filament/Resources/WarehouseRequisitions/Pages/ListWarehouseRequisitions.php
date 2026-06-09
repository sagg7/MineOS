<?php

namespace App\Filament\Resources\WarehouseRequisitions\Pages;

use App\Filament\Resources\WarehouseRequisitions\WarehouseRequisitionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWarehouseRequisitions extends ListRecords
{
    protected static string $resource = WarehouseRequisitionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
