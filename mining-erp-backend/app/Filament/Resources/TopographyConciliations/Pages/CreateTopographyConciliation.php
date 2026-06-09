<?php

namespace App\Filament\Resources\TopographyConciliations\Pages;

use App\Filament\Resources\TopographyConciliations\TopographyConciliationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTopographyConciliation extends CreateRecord
{
    protected static string $resource = TopographyConciliationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
