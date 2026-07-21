<?php

namespace App\Filament\Resources\HaulageRecords\Pages;

use App\Filament\Resources\HaulageRecords\HaulageRecordResource;
use Filament\Resources\Pages\CreateRecord;

class CreateHaulageRecord extends CreateRecord
{
    protected static string $resource = HaulageRecordResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['recorded_by'] = auth()->id();

        return $data;
    }
}
