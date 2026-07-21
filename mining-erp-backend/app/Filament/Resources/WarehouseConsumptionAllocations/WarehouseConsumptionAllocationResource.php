<?php

namespace App\Filament\Resources\WarehouseConsumptionAllocations;

use App\Filament\Resources\WarehouseConsumptionAllocations\Pages\CreateWarehouseConsumptionAllocation;
use App\Filament\Resources\WarehouseConsumptionAllocations\Pages\EditWarehouseConsumptionAllocation;
use App\Filament\Resources\WarehouseConsumptionAllocations\Pages\ListWarehouseConsumptionAllocations;
use App\Filament\Resources\WarehouseConsumptionAllocations\Schemas\WarehouseConsumptionAllocationForm;
use App\Filament\Resources\WarehouseConsumptionAllocations\Tables\WarehouseConsumptionAllocationsTable;
use App\Modules\Warehouse\Models\WarehouseConsumptionAllocation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class WarehouseConsumptionAllocationResource extends Resource
{
    protected static ?string $model = WarehouseConsumptionAllocation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquaresPlus;

    protected static ?string $recordTitleAttribute = 'destination_reference';

    protected static ?string $slug = 'warehouse-consumption-allocations';

    protected static ?int $navigationSort = 22;

    public static function form(Schema $schema): Schema
    {
        return WarehouseConsumptionAllocationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WarehouseConsumptionAllocationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWarehouseConsumptionAllocations::route('/'),
            'create' => CreateWarehouseConsumptionAllocation::route('/create'),
            'edit' => EditWarehouseConsumptionAllocation::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('warehouse.allocations.view')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('warehouse.allocations.create')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('warehouse.allocations.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('warehouse.allocations.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.warehouse_allocations.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.supply_chain');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.warehouse_allocations.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.warehouse_allocations.plural');
    }
}
