<?php

namespace App\Filament\Resources\PayrollAcknowledgements\Pages;

use App\Filament\Resources\PayrollAcknowledgements\PayrollAcknowledgementResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPayrollAcknowledgement extends EditRecord
{
    protected static string $resource = PayrollAcknowledgementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
