<?php

namespace App\Filament\Resources\PayrollRuns\Pages;

use App\Filament\Resources\PayrollRuns\PayrollRunResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPayrollRun extends EditRecord
{
    protected static string $resource = PayrollRunResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateLines')
                ->label(__('panel.resources.payroll_runs.actions.generate_lines'))
                ->action(function (): void {
                    $this->record->generateLinesFromOperationalPayments();
                }),
            Action::make('approveForDirection')
                ->label(__('panel.resources.payroll_runs.actions.send_to_direction'))
                ->action(function (): void {
                    $this->record->approveForDirection(auth()->id());
                }),
            Action::make('authorize')
                ->label(__('panel.resources.payroll_runs.actions.authorize'))
                ->action(function (): void {
                    $this->record->authorize(auth()->id());
                }),
            DeleteAction::make(),
        ];
    }
}
