<?php

namespace App\Filament\Resources\TopographyConciliations\Pages;

use App\Filament\Resources\TopographyConciliations\TopographyConciliationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTopographyConciliations extends ListRecords
{
    protected static string $resource = TopographyConciliationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
