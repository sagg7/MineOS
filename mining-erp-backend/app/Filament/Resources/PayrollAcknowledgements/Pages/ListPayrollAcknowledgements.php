<?php

namespace App\Filament\Resources\PayrollAcknowledgements\Pages;

use App\Filament\Resources\PayrollAcknowledgements\PayrollAcknowledgementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPayrollAcknowledgements extends ListRecords
{
    protected static string $resource = PayrollAcknowledgementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
