<?php

namespace App\Filament\Resources\BlastingReports\Pages;

use App\Filament\Resources\BlastingReports\BlastingReportResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBlastingReport extends CreateRecord
{
    protected static string $resource = BlastingReportResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['recorded_by'] = auth()->id();

        return $data;
    }
}
