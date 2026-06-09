<?php

namespace App\Filament\Resources\WarehouseRequisitions\Pages;

use App\Filament\Resources\WarehouseRequisitions\WarehouseRequisitionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWarehouseRequisition extends EditRecord
{
    protected static string $resource = WarehouseRequisitionResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
