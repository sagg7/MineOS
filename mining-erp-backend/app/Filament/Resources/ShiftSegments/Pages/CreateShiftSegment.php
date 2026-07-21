<?php

namespace App\Filament\Resources\ShiftSegments\Pages;

use App\Filament\Resources\ShiftSegments\ShiftSegmentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateShiftSegment extends CreateRecord
{
    protected static string $resource = ShiftSegmentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
