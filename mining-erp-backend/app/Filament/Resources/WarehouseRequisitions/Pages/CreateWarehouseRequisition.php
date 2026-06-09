<?php

namespace App\Filament\Resources\WarehouseRequisitions\Pages;

use App\Filament\Resources\WarehouseRequisitions\WarehouseRequisitionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWarehouseRequisition extends CreateRecord
{
    protected static string $resource = WarehouseRequisitionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['requested_by'] = auth()->id();

        return $data;
    }
}
