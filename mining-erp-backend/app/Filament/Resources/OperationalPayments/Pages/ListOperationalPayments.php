<?php

namespace App\Filament\Resources\OperationalPayments\Pages;

use App\Filament\Resources\OperationalPayments\OperationalPaymentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOperationalPayments extends ListRecords
{
    protected static string $resource = OperationalPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
