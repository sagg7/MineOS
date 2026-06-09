<?php

namespace App\Filament\Resources\ShiftFronts;

use App\Filament\Resources\ShiftFronts\Pages\CreateShiftFront;
use App\Filament\Resources\ShiftFronts\Pages\EditShiftFront;
use App\Filament\Resources\ShiftFronts\Pages\ListShiftFronts;
use App\Filament\Resources\ShiftFronts\Schemas\ShiftFrontForm;
use App\Filament\Resources\ShiftFronts\Tables\ShiftFrontsTable;
use App\Modules\Operations\Models\ShiftFront;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShiftFrontResource extends Resource
{
    protected static ?string $model = ShiftFront::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'label';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return ShiftFrontForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShiftFrontsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShiftFronts::route('/'),
            'create' => CreateShiftFront::route('/create'),
            'edit' => EditShiftFront::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('catalogs.fronts.view')
            || auth()->user()?->hasPermission('operations.catalogs.manage')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('catalogs.fronts.create')
            || auth()->user()?->hasPermission('operations.catalogs.manage')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('catalogs.fronts.update')
            || auth()->user()?->hasPermission('operations.catalogs.manage')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('catalogs.fronts.delete')
            || auth()->user()?->hasPermission('operations.catalogs.manage')
            || false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.catalogs.fronts.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.catalogs');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.catalogs.fronts.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.catalogs.fronts.plural');
    }
}
