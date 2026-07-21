<?php

namespace App\Filament\Resources\SupplyItems;

use App\Filament\Resources\SupplyItems\Pages\CreateSupplyItem;
use App\Filament\Resources\SupplyItems\Pages\EditSupplyItem;
use App\Filament\Resources\SupplyItems\Pages\ListSupplyItems;
use App\Filament\Resources\SupplyItems\Schemas\SupplyItemForm;
use App\Filament\Resources\SupplyItems\Tables\SupplyItemsTable;
use App\Modules\Warehouse\Models\SupplyItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SupplyItemResource extends Resource
{
    protected static ?string $model = SupplyItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'supply-items';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return SupplyItemForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SupplyItemsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSupplyItems::route('/'),
            'create' => CreateSupplyItem::route('/create'),
            'edit' => EditSupplyItem::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('supply.items.view') || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('supply.items.create') || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('supply.items.update') || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin') || auth()->user()?->hasPermission('supply.items.delete') || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.supply_items.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.catalogs');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.supply_items.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.supply_items.plural');
    }
}
