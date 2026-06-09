<?php

namespace App\Filament\Resources\ShiftEvidences\Pages;

use App\Filament\Resources\ShiftEvidences\ShiftEvidenceResource;
use Filament\Resources\Pages\CreateRecord;

class CreateShiftEvidence extends CreateRecord
{
    protected static string $resource = ShiftEvidenceResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['uploaded_by'] = auth()->id();

        return $data;
    }
}
