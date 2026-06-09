<?php

namespace App\Filament\Resources\ShiftValidations;

use App\Filament\Resources\ShiftValidations\Pages\CreateShiftValidation;
use App\Filament\Resources\ShiftValidations\Pages\EditShiftValidation;
use App\Filament\Resources\ShiftValidations\Pages\ListShiftValidations;
use App\Filament\Resources\ShiftValidations\Schemas\ShiftValidationForm;
use App\Filament\Resources\ShiftValidations\Tables\ShiftValidationsTable;
use App\Modules\Operations\Models\ShiftValidation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShiftValidationResource extends Resource
{
    protected static ?string $model = ShiftValidation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $recordTitleAttribute = 'decision';

    protected static ?string $slug = 'shift-validations';

    protected static ?int $navigationSort = 18;

    public static function form(Schema $schema): Schema
    {
        return ShiftValidationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShiftValidationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShiftValidations::route('/'),
            'create' => CreateShiftValidation::route('/create'),
            'edit' => EditShiftValidation::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('validations.view')
            || auth()->user()?->hasPermission('shift.validation.review')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('validations.create')
            || auth()->user()?->hasPermission('shift.validation.review')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('validations.update')
            || auth()->user()?->hasPermission('shift.validation.review')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('validations.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.validations.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.operations');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.validations.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.validations.plural');
    }
}
