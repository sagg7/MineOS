<?php

namespace App\Filament\Resources\ShiftIncidentCategories;

use App\Filament\Resources\ShiftIncidentCategories\Pages\CreateShiftIncidentCategory;
use App\Filament\Resources\ShiftIncidentCategories\Pages\EditShiftIncidentCategory;
use App\Filament\Resources\ShiftIncidentCategories\Pages\ListShiftIncidentCategories;
use App\Filament\Resources\ShiftIncidentCategories\Schemas\ShiftIncidentCategoryForm;
use App\Filament\Resources\ShiftIncidentCategories\Tables\ShiftIncidentCategoriesTable;
use App\Modules\Operations\Models\ShiftIncidentCategory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShiftIncidentCategoryResource extends Resource
{
    protected static ?string $model = ShiftIncidentCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'label';

    protected static ?int $navigationSort = 40;

    public static function form(Schema $schema): Schema
    {
        return ShiftIncidentCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShiftIncidentCategoriesTable::configure($table);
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
            'index' => ListShiftIncidentCategories::route('/'),
            'create' => CreateShiftIncidentCategory::route('/create'),
            'edit' => EditShiftIncidentCategory::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('catalogs.incident_categories.view')
            || auth()->user()?->hasPermission('operations.catalogs.manage')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('catalogs.incident_categories.create')
            || auth()->user()?->hasPermission('operations.catalogs.manage')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('catalogs.incident_categories.update')
            || auth()->user()?->hasPermission('operations.catalogs.manage')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('catalogs.incident_categories.delete')
            || auth()->user()?->hasPermission('operations.catalogs.manage')
            || false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.catalogs.incident_categories.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.catalogs');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.catalogs.incident_categories.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.catalogs.incident_categories.plural');
    }
}
