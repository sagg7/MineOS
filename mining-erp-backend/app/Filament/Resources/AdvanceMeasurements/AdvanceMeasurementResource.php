<?php

namespace App\Filament\Resources\AdvanceMeasurements;

use App\Filament\Resources\AdvanceMeasurements\Pages\CreateAdvanceMeasurement;
use App\Filament\Resources\AdvanceMeasurements\Pages\EditAdvanceMeasurement;
use App\Filament\Resources\AdvanceMeasurements\Pages\ListAdvanceMeasurements;
use App\Filament\Resources\AdvanceMeasurements\Schemas\AdvanceMeasurementForm;
use App\Filament\Resources\AdvanceMeasurements\Tables\AdvanceMeasurementsTable;
use App\Modules\Operations\Models\AdvanceMeasurement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class AdvanceMeasurementResource extends Resource
{
    protected static ?string $model = AdvanceMeasurement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?string $recordTitleAttribute = 'front_id';

    protected static ?string $slug = 'advance-measurements';

    protected static ?int $navigationSort = 13;

    public static function form(Schema $schema): Schema
    {
        return AdvanceMeasurementForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AdvanceMeasurementsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdvanceMeasurements::route('/'),
            'create' => CreateAdvanceMeasurement::route('/create'),
            'edit' => EditAdvanceMeasurement::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('advance_measurements.view')
            || auth()->user()?->hasPermission('shift.capture.view')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('advance_measurements.create')
            || auth()->user()?->hasPermission('shift.capture.create')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('advance_measurements.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('advance_measurements.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.advance_measurements.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.operations');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.advance_measurements.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.advance_measurements.plural');
    }
}
