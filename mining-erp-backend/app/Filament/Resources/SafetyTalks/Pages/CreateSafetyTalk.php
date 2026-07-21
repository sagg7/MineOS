<?php

namespace App\Filament\Resources\SafetyTalks\Pages;

use App\Filament\Resources\SafetyTalks\SafetyTalkResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSafetyTalk extends CreateRecord
{
    protected static string $resource = SafetyTalkResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
