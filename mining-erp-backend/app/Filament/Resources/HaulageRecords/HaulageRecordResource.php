<?php

namespace App\Filament\Resources\HaulageRecords;

use App\Filament\Resources\HaulageRecords\Pages\CreateHaulageRecord;
use App\Filament\Resources\HaulageRecords\Pages\EditHaulageRecord;
use App\Filament\Resources\HaulageRecords\Pages\ListHaulageRecords;
use App\Filament\Resources\HaulageRecords\Schemas\HaulageRecordForm;
use App\Filament\Resources\HaulageRecords\Tables\HaulageRecordsTable;
use App\Modules\Operations\Models\HaulageRecord;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class HaulageRecordResource extends Resource
{
    protected static ?string $model = HaulageRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $recordTitleAttribute = 'operator_name';

    protected static ?string $slug = 'haulage-records';

    protected static ?int $navigationSort = 16;

    public static function form(Schema $schema): Schema
    {
        return HaulageRecordForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HaulageRecordsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHaulageRecords::route('/'),
            'create' => CreateHaulageRecord::route('/create'),
            'edit' => EditHaulageRecord::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('haulage_records.view')
            || auth()->user()?->hasPermission('shift.capture.view')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('haulage_records.create')
            || auth()->user()?->hasPermission('shift.capture.production')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('haulage_records.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('haulage_records.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.haulage_records.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.operations');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.haulage_records.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.haulage_records.plural');
    }
}
