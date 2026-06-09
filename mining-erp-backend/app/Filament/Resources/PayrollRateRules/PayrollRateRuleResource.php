<?php

namespace App\Filament\Resources\PayrollRateRules;

use App\Filament\Resources\PayrollRateRules\Pages\CreatePayrollRateRule;
use App\Filament\Resources\PayrollRateRules\Pages\EditPayrollRateRule;
use App\Filament\Resources\PayrollRateRules\Pages\ListPayrollRateRules;
use App\Filament\Resources\PayrollRateRules\Schemas\PayrollRateRuleForm;
use App\Filament\Resources\PayrollRateRules\Tables\PayrollRateRulesTable;
use App\Modules\Payments\Models\PayrollRateRule;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PayrollRateRuleResource extends Resource
{
    protected static ?string $model = PayrollRateRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $recordTitleAttribute = 'metric_type';

    protected static ?string $slug = 'payroll-rate-rules';

    protected static ?int $navigationSort = 9;

    public static function form(Schema $schema): Schema
    {
        return PayrollRateRuleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PayrollRateRulesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayrollRateRules::route('/'),
            'create' => CreatePayrollRateRule::route('/create'),
            'edit' => EditPayrollRateRule::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payments.rates.view')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payments.rates.create')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payments.rates.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payments.rates.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.payroll_rates.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.finance');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.payroll_rates.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.payroll_rates.plural');
    }
}
