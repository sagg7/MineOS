<?php

namespace App\Filament\Resources\ShiftCrews;

use App\Filament\Resources\ShiftCrews\Pages\CreateShiftCrew;
use App\Filament\Resources\ShiftCrews\Pages\EditShiftCrew;
use App\Filament\Resources\ShiftCrews\Pages\ListShiftCrews;
use App\Filament\Resources\ShiftCrews\Schemas\ShiftCrewForm;
use App\Filament\Resources\ShiftCrews\Tables\ShiftCrewsTable;
use App\Modules\Operations\Models\ShiftCrew;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShiftCrewResource extends Resource
{
    protected static ?string $model = ShiftCrew::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'label';

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return ShiftCrewForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShiftCrewsTable::configure($table);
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
            'index' => ListShiftCrews::route('/'),
            'create' => CreateShiftCrew::route('/create'),
            'edit' => EditShiftCrew::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('catalogs.crews.view')
            || auth()->user()?->hasPermission('operations.catalogs.manage')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('catalogs.crews.create')
            || auth()->user()?->hasPermission('operations.catalogs.manage')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('catalogs.crews.update')
            || auth()->user()?->hasPermission('operations.catalogs.manage')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('catalogs.crews.delete')
            || auth()->user()?->hasPermission('operations.catalogs.manage')
            || false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.catalogs.crews.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.catalogs');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.catalogs.crews.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.catalogs.crews.plural');
    }
}
