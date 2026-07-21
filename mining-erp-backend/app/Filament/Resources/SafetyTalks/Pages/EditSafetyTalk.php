<?php

namespace App\Filament\Resources\SafetyTalks\Pages;

use App\Filament\Resources\SafetyTalks\SafetyTalkResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSafetyTalk extends EditRecord
{
    protected static string $resource = SafetyTalkResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
