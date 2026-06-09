<?php

namespace App\Filament\Resources\ShiftCrews\Pages;

use App\Filament\Resources\ShiftCrews\ShiftCrewResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShiftCrew extends EditRecord
{
    protected static string $resource = ShiftCrewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
