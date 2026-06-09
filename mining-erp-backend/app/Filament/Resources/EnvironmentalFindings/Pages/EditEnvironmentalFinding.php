<?php

namespace App\Filament\Resources\EnvironmentalFindings\Pages;

use App\Filament\Resources\EnvironmentalFindings\EnvironmentalFindingResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEnvironmentalFinding extends EditRecord
{
    protected static string $resource = EnvironmentalFindingResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
