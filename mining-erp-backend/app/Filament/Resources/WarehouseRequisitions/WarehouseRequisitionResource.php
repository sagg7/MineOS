<?php

namespace App\Filament\Resources\WarehouseRequisitions;

use App\Filament\Resources\WarehouseRequisitions\Pages\CreateWarehouseRequisition;
use App\Filament\Resources\WarehouseRequisitions\Pages\EditWarehouseRequisition;
use App\Filament\Resources\WarehouseRequisitions\Pages\ListWarehouseRequisitions;
use App\Filament\Resources\WarehouseRequisitions\RelationManagers\PurchaseRequestsRelationManager;
use App\Filament\Resources\WarehouseRequisitions\Schemas\WarehouseRequisitionForm;
use App\Filament\Resources\WarehouseRequisitions\Tables\WarehouseRequisitionsTable;
use App\Modules\Warehouse\Models\WarehouseRequisition;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class WarehouseRequisitionResource extends Resource
{
    protected static ?string $model = WarehouseRequisition::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $recordTitleAttribute = 'request_code';

    protected static ?string $slug = 'warehouse-requisitions';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return WarehouseRequisitionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WarehouseRequisitionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            PurchaseRequestsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWarehouseRequisitions::route('/'),
            'create' => CreateWarehouseRequisition::route('/create'),
            'edit' => EditWarehouseRequisition::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('warehouse.requisitions.view')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('warehouse.requisitions.create')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('warehouse.requisitions.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('warehouse.requisitions.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.warehouse.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.supply_chain');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.warehouse.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.warehouse.plural');
    }
}
