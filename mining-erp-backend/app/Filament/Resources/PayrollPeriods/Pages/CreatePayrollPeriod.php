<?php

namespace App\Filament\Resources\PayrollPeriods\Pages;

use App\Filament\Resources\PayrollPeriods\PayrollPeriodResource;
use App\Modules\Payments\Support\PayrollPeriodWindow;
use Filament\Resources\Pages\CreateRecord;

class CreatePayrollPeriod extends CreateRecord
{
    protected static string $resource = PayrollPeriodResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = $this->normalizePeriodData($data);
        $data['created_by'] = auth()->id();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizePeriodData(array $data): array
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
