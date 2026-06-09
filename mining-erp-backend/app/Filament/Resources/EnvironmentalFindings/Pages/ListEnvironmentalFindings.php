<?php

namespace App\Filament\Resources\EnvironmentalFindings\Pages;

use App\Filament\Resources\EnvironmentalFindings\EnvironmentalFindingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEnvironmentalFindings extends ListRecords
{
    protected static string $resource = EnvironmentalFindingResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
