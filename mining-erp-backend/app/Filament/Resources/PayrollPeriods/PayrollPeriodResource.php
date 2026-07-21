<?php

namespace App\Filament\Resources\PayrollPeriods;

use App\Filament\Resources\PayrollPeriods\Pages\CreatePayrollPeriod;
use App\Filament\Resources\PayrollPeriods\Pages\EditPayrollPeriod;
use App\Filament\Resources\PayrollPeriods\Pages\ListPayrollPeriods;
use App\Filament\Resources\PayrollPeriods\Schemas\PayrollPeriodForm;
use App\Filament\Resources\PayrollPeriods\Tables\PayrollPeriodsTable;
use App\Modules\Payments\Models\PayrollPeriod;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PayrollPeriodResource extends Resource
{
    protected static ?string $model = PayrollPeriod::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'payroll-periods';

    protected static ?int $navigationSort = 12;

    public static function form(Schema $schema): Schema
    {
        return PayrollPeriodForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PayrollPeriodsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayrollPeriods::route('/'),
            'create' => CreatePayrollPeriod::route('/create'),
            'edit' => EditPayrollPeriod::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payroll.periods.view')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payroll.periods.create')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payroll.periods.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payroll.periods.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.payroll_periods.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.finance');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.payroll_periods.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.payroll_periods.plural');
    }
}
