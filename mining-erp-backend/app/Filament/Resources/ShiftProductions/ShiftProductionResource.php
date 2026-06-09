<?php

namespace App\Filament\Resources\ShiftProductions;

use App\Filament\Resources\ShiftProductions\Pages\CreateShiftProduction;
use App\Filament\Resources\ShiftProductions\Pages\EditShiftProduction;
use App\Filament\Resources\ShiftProductions\Pages\ListShiftProductions;
use App\Filament\Resources\ShiftProductions\Schemas\ShiftProductionForm;
use App\Filament\Resources\ShiftProductions\Tables\ShiftProductionsTable;
use App\Modules\Operations\Models\ShiftProduction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShiftProductionResource extends Resource
{
    protected static ?string $model = ShiftProduction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?string $recordTitleAttribute = 'metric_type';

    protected static ?string $slug = 'shift-productions';

    protected static ?int $navigationSort = 15;

    public static function form(Schema $schema): Schema
    {
        return ShiftProductionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShiftProductionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShiftProductions::route('/'),
            'create' => CreateShiftProduction::route('/create'),
            'edit' => EditShiftProduction::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('productions.view')
            || auth()->user()?->hasPermission('shift.capture.production')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('productions.create')
            || auth()->user()?->hasPermission('shift.capture.production')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('productions.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('productions.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.productions.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.operations');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.productions.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.productions.plural');
    }
}
