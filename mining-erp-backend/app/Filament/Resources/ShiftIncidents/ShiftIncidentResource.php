<?php

namespace App\Filament\Resources\ShiftIncidents;

use App\Filament\Resources\ShiftIncidents\Pages\CreateShiftIncident;
use App\Filament\Resources\ShiftIncidents\Pages\EditShiftIncident;
use App\Filament\Resources\ShiftIncidents\Pages\ListShiftIncidents;
use App\Filament\Resources\ShiftIncidents\Schemas\ShiftIncidentForm;
use App\Filament\Resources\ShiftIncidents\Tables\ShiftIncidentsTable;
use App\Modules\Operations\Models\ShiftIncident;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShiftIncidentResource extends Resource
{
    protected static ?string $model = ShiftIncident::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?string $recordTitleAttribute = 'category';

    protected static ?string $slug = 'shift-incidents';

    protected static ?int $navigationSort = 16;

    public static function form(Schema $schema): Schema
    {
        return ShiftIncidentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShiftIncidentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShiftIncidents::route('/'),
            'create' => CreateShiftIncident::route('/create'),
            'edit' => EditShiftIncident::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('incidents.view')
            || auth()->user()?->hasPermission('shift.capture.incident')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('incidents.create')
            || auth()->user()?->hasPermission('shift.capture.incident')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('incidents.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('incidents.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.incidents.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.operations');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.incidents.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.incidents.plural');
    }
}
