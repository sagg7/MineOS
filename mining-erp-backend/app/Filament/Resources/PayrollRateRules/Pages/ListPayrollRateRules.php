<?php

namespace App\Filament\Resources\PayrollRateRules\Pages;

use App\Filament\Resources\PayrollRateRules\PayrollRateRuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPayrollRateRules extends ListRecords
{
    protected static string $resource = PayrollRateRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
