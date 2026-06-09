<?php

namespace App\Filament\Resources\PayrollRateRules\Pages;

use App\Filament\Resources\PayrollRateRules\PayrollRateRuleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPayrollRateRule extends EditRecord
{
    protected static string $resource = PayrollRateRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
