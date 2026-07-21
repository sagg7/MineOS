<?php

namespace App\Filament\Resources\HaulageRecords\Pages;

use App\Filament\Resources\HaulageRecords\HaulageRecordResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHaulageRecord extends EditRecord
{
    protected static string $resource = HaulageRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
