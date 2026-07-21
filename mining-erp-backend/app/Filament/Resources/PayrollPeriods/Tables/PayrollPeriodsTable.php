<?php

namespace App\Filament\Resources\PayrollPeriods\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PayrollPeriodsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('panel.resources.payroll_periods.fields.name'))->searchable(),
                TextColumn::make('period_type')
                    ->label(__('panel.resources.payroll_periods.fields.period_type'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('panel.resources.payroll_periods.types.'.$state)),
                TextColumn::make('starts_on')->label(__('panel.resources.payroll_periods.fields.starts_on'))->date(),
                TextColumn::make('ends_on')->label(__('panel.resources.payroll_periods.fields.ends_on'))->date(),
                IconColumn::make('is_custom_range')->label(__('panel.resources.payroll_periods.fields.is_custom_range'))->boolean(),
                TextColumn::make('week_starts_on')
                    ->label(__('panel.resources.payroll_periods.fields.week_starts_on'))
                    ->formatStateUsing(fn ($state): string => match ((int) $state) {
                        0 => __('panel.resources.payroll_periods.weekdays.sunday'),
                        1 => __('panel.resources.payroll_periods.weekdays.monday'),
                        2 => __('panel.resources.payroll_periods.weekdays.tuesday'),
                        3 => __('panel.resources.payroll_periods.weekdays.wednesday'),
                        4 => __('panel.resources.payroll_periods.weekdays.thursday'),
                        5 => __('panel.resources.payroll_periods.weekdays.friday'),
                        6 => __('panel.resources.payroll_periods.weekdays.saturday'),
                        default => __('panel.common.na'),
                    }),
                TextColumn::make('project_code')->label(__('panel.resources.payroll_periods.fields.project_code'))->placeholder(__('panel.common.na')),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
