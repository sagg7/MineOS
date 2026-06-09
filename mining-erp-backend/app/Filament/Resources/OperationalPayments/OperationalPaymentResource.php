<?php

namespace App\Filament\Resources\OperationalPayments;

use App\Filament\Resources\OperationalPayments\Pages\CreateOperationalPayment;
use App\Filament\Resources\OperationalPayments\Pages\EditOperationalPayment;
use App\Filament\Resources\OperationalPayments\Pages\ListOperationalPayments;
use App\Filament\Resources\OperationalPayments\Schemas\OperationalPaymentForm;
use App\Filament\Resources\OperationalPayments\Tables\OperationalPaymentsTable;
use App\Modules\Payments\Models\OperationalPayment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class OperationalPaymentResource extends Resource
{
    protected static ?string $model = OperationalPayment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $recordTitleAttribute = 'employee_name';

    protected static ?string $slug = 'operational-payments';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return OperationalPaymentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OperationalPaymentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOperationalPayments::route('/'),
            'create' => CreateOperationalPayment::route('/create'),
            'edit' => EditOperationalPayment::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payments.operational.view')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payments.operational.create')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payments.operational.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('payments.operational.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.payments.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.finance');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.payments.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.payments.plural');
    }
}
