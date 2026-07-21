<?php

namespace App\Filament\Resources\PayrollPeriods\Schemas;

use App\Modules\Payments\Support\PayrollPeriodWindow;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PayrollPeriodForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('panel.resources.payroll_periods.fields.name'))->required(),
            Select::make('period_type')
                ->label(__('panel.resources.payroll_periods.fields.period_type'))
                ->options([
                    'weekly' => __('panel.resources.payroll_periods.types.weekly'),
                    'custom' => __('panel.resources.payroll_periods.types.custom'),
                ])
                ->default('weekly')
                ->live()
                ->required(),
            Select::make('week_starts_on')
                ->label(__('panel.resources.payroll_periods.fields.week_starts_on'))
                ->options([
                    0 => __('panel.resources.payroll_periods.weekdays.sunday'),
                    1 => __('panel.resources.payroll_periods.weekdays.monday'),
                    2 => __('panel.resources.payroll_periods.weekdays.tuesday'),
                    3 => __('panel.resources.payroll_periods.weekdays.wednesday'),
                    4 => __('panel.resources.payroll_periods.weekdays.thursday'),
                    5 => __('panel.resources.payroll_periods.weekdays.friday'),
                    6 => __('panel.resources.payroll_periods.weekdays.saturday'),
                ])
                ->default(4)
                ->visible(fn (Get $get): bool => $get('period_type') === 'weekly')
                ->live()
                ->afterStateUpdated(fn ($state, Get $get, Set $set) => self::syncWeeklyWindow($get, $set))
                ->helperText(__('panel.resources.payroll_periods.hints.week_starts_on')),
            DatePicker::make('reference_date')
                ->label(__('panel.resources.payroll_periods.fields.reference_date'))
                ->visible(fn (Get $get): bool => $get('period_type') === 'weekly')
                ->live()
                ->dehydrated(false)
                ->default(now()->toDateString())
                ->afterStateHydrated(function ($state, Set $set, $record): void {
                    if (filled($state)) {
                        return;
                    }

                    $set('reference_date', $record?->starts_on?->toDateString() ?? now()->toDateString());
                })
                ->afterStateUpdated(fn ($state, Get $get, Set $set) => self::syncWeeklyWindow($get, $set))
                ->helperText(__('panel.resources.payroll_periods.hints.reference_date')),
            DatePicker::make('starts_on')
                ->label(__('panel.resources.payroll_periods.fields.starts_on'))
                ->readOnly(fn (Get $get): bool => $get('period_type') === 'weekly')
                ->required(),
            DatePicker::make('ends_on')
                ->label(__('panel.resources.payroll_periods.fields.ends_on'))
                ->readOnly(fn (Get $get): bool => $get('period_type') === 'weekly')
                ->required(),
            Toggle::make('is_custom_range')->label(__('panel.resources.payroll_periods.fields.is_custom_range'))->disabled(),
            TextInput::make('project_code')->label(__('panel.resources.payroll_periods.fields.project_code'))->maxLength(80),
        ]);
    }

    private static function syncWeeklyWindow(Get $get, Set $set): void
    {
        if ($get('period_type') !== 'weekly') {
            $set('is_custom_range', true);

            return;
        }

        $referenceDate = $get('reference_date');
        $weekStartsOn = $get('week_starts_on');

        if (blank($referenceDate) || $weekStartsOn === null || $weekStartsOn === '') {
            return;
        }

        [$startsOn, $endsOn] = PayrollPeriodWindow::fromReferenceDate(
            referenceDate: $referenceDate,
            weekStartsOn: (int) $weekStartsOn,
        );

        $set('starts_on', $startsOn->toDateString());
        $set('ends_on', $endsOn->toDateString());
        $set('is_custom_range', false);
    }
}
