<?php

namespace App\Filament\Resources\PayrollAcknowledgements;

use App\Filament\Resources\PayrollAcknowledgements\Pages\CreatePayrollAcknowledgement;
use App\Filament\Resources\PayrollAcknowledgements\Pages\EditPayrollAcknowledgement;
use App\Filament\Resources\PayrollAcknowledgements\Pages\ListPayrollAcknowledgements;
use App\Filament\Resources\PayrollAcknowledgements\Schemas\PayrollAcknowledgementForm;
use App\Filament\Resources\PayrollAcknowledgements\Tables\PayrollAcknowledgementsTable;
use App\Modules\Payments\Models\PayrollAcknowledgement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PayrollAcknowledgementResource extends Resource
{
    protected static ?string $model = PayrollAcknowledgement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?string $recordTitleAttribute = 'signature_token';

    protected static ?string $slug = 'payroll-acknowledgements';

    protected static ?int $navigationSort = 14;

    public static function form(Schema $schema): Schema
    {
        return PayrollAcknowledgementForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PayrollAcknowledgementsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayrollAcknowledgements::route('/'),
            'create' => CreatePayrollAcknowledgement::route('/create'),
            'edit' => EditPayrollAcknowledgement::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payroll.acknowledgements.view')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payroll.acknowledgements.create')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payroll.acknowledgements.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payroll.acknowledgements.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.payroll_acknowledgements.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.finance');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.payroll_acknowledgements.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.payroll_acknowledgements.plural');
    }
}
