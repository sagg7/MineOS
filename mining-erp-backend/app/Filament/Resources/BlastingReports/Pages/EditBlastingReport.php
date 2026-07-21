<?php

namespace App\Filament\Resources\BlastingReports\Pages;

use App\Filament\Resources\BlastingReports\BlastingReportResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBlastingReport extends EditRecord
{
    protected static string $resource = BlastingReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
