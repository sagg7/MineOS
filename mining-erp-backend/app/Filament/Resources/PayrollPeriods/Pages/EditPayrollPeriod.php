<?php

namespace App\Filament\Resources\PayrollPeriods\Pages;

use App\Filament\Resources\PayrollPeriods\PayrollPeriodResource;
use App\Modules\Payments\Support\PayrollPeriodWindow;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPayrollPeriod extends EditRecord
{
    protected static string $resource = PayrollPeriodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (($data['period_type'] ?? 'custom') === 'weekly') {
            $data['reference_date'] = $data['starts_on'] ?? null;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['period_type'] ?? 'custom') !== 'weekly') {
            unset($data['reference_date']);
            $data['is_custom_range'] = true;
            $data['week_starts_on'] = null;

            return $data;
        }

        [$startsOn, $endsOn] = PayrollPeriodWindow::fromReferenceDate(
            referenceDate: $data['reference_date'] ?? $data['starts_on'],
            weekStartsOn: (int) ($data['week_starts_on'] ?? 4),
        );

        unset($data['reference_date']);
        $data['starts_on'] = $startsOn->toDateString();
        $data['ends_on'] = $endsOn->toDateString();
        $data['is_custom_range'] = false;

        return $data;
    }
}
