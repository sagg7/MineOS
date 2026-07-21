<?php

namespace App\Filament\Resources\ShiftSegments\Pages;

use App\Filament\Resources\ShiftSegments\ShiftSegmentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShiftSegment extends EditRecord
{
    protected static string $resource = ShiftSegmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
