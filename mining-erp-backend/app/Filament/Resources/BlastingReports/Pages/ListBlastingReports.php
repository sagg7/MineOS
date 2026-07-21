<?php

namespace App\Filament\Resources\BlastingReports\Pages;

use App\Filament\Resources\BlastingReports\BlastingReportResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBlastingReports extends ListRecords
{
    protected static string $resource = BlastingReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
