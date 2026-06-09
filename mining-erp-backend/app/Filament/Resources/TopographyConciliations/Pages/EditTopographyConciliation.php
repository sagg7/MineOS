<?php

namespace App\Filament\Resources\TopographyConciliations\Pages;

use App\Filament\Resources\TopographyConciliations\TopographyConciliationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTopographyConciliation extends EditRecord
{
    protected static string $resource = TopographyConciliationResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
