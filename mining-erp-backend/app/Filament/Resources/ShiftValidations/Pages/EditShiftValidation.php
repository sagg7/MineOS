<?php

namespace App\Filament\Resources\ShiftValidations\Pages;

use App\Filament\Resources\ShiftValidations\ShiftValidationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShiftValidation extends EditRecord
{
    protected static string $resource = ShiftValidationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
