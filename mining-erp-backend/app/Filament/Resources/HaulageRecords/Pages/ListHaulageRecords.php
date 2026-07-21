<?php

namespace App\Filament\Resources\HaulageRecords\Pages;

use App\Filament\Resources\HaulageRecords\HaulageRecordResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHaulageRecords extends ListRecords
{
    protected static string $resource = HaulageRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
