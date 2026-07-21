<?php

namespace App\Filament\Resources\SupplyItems\Pages;

use App\Filament\Resources\SupplyItems\SupplyItemResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSupplyItem extends CreateRecord
{
    protected static string $resource = SupplyItemResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
