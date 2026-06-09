<?php

namespace App\Filament\Resources\ShiftProductions\Pages;

use App\Filament\Resources\ShiftProductions\ShiftProductionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShiftProduction extends EditRecord
{
    protected static string $resource = ShiftProductionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
