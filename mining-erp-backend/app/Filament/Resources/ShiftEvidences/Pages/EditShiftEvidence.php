<?php

namespace App\Filament\Resources\ShiftEvidences\Pages;

use App\Filament\Resources\ShiftEvidences\ShiftEvidenceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShiftEvidence extends EditRecord
{
    protected static string $resource = ShiftEvidenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
