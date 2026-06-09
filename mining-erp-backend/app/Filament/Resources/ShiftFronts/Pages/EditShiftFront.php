<?php

namespace App\Filament\Resources\ShiftFronts\Pages;

use App\Filament\Resources\ShiftFronts\ShiftFrontResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShiftFront extends EditRecord
{
    protected static string $resource = ShiftFrontResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
