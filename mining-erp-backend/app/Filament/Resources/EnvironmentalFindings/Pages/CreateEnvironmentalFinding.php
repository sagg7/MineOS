<?php

namespace App\Filament\Resources\EnvironmentalFindings\Pages;

use App\Filament\Resources\EnvironmentalFindings\EnvironmentalFindingResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEnvironmentalFinding extends CreateRecord
{
    protected static string $resource = EnvironmentalFindingResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['reported_by'] = auth()->id();

        return $data;
    }
}
