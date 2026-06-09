<?php

namespace App\Filament\Resources\EquipmentConsumptions;

use App\Filament\Resources\EquipmentConsumptions\Pages\CreateEquipmentConsumption;
use App\Filament\Resources\EquipmentConsumptions\Pages\EditEquipmentConsumption;
use App\Filament\Resources\EquipmentConsumptions\Pages\ListEquipmentConsumptions;
use App\Filament\Resources\EquipmentConsumptions\Schemas\EquipmentConsumptionForm;
use App\Filament\Resources\EquipmentConsumptions\Tables\EquipmentConsumptionsTable;
use App\Modules\Assets\Models\EquipmentConsumption;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class EquipmentConsumptionResource extends Resource
{
    protected static ?string $model = EquipmentConsumption::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?string $recordTitleAttribute = 'equipment_name';

    protected static ?string $slug = 'equipment-consumptions';

    protected static ?int $navigationSort = 55;

    public static function form(Schema $schema): Schema
    {
        return EquipmentConsumptionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EquipmentConsumptionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEquipmentConsumptions::route('/'),
            'create' => CreateEquipmentConsumption::route('/create'),
            'edit' => EditEquipmentConsumption::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('equipment.consumptions.view')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('equipment.consumptions.create')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('equipment.consumptions.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('equipment.consumptions.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.equipment.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.operations');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.equipment.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.equipment.plural');
    }
}
