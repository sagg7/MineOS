<?php

namespace App\Filament\Resources\OperationalPayments\Pages;

use App\Filament\Resources\OperationalPayments\OperationalPaymentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOperationalPayment extends EditRecord
{
    protected static string $resource = OperationalPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
