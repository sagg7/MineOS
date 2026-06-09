<?php

namespace App\Filament\Resources\ShiftProductions\Pages;

use App\Filament\Resources\ShiftProductions\ShiftProductionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateShiftProduction extends CreateRecord
{
    protected static string $resource = ShiftProductionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
