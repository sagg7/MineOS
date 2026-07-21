<?php

namespace App\Filament\Resources\SafetyTalks\Pages;

use App\Filament\Resources\SafetyTalks\SafetyTalkResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSafetyTalks extends ListRecords
{
    protected static string $resource = SafetyTalkResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
