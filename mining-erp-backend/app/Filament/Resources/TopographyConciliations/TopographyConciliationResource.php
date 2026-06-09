<?php

namespace App\Filament\Resources\TopographyConciliations;

use App\Filament\Resources\TopographyConciliations\Pages\CreateTopographyConciliation;
use App\Filament\Resources\TopographyConciliations\Pages\EditTopographyConciliation;
use App\Filament\Resources\TopographyConciliations\Pages\ListTopographyConciliations;
use App\Filament\Resources\TopographyConciliations\Schemas\TopographyConciliationForm;
use App\Filament\Resources\TopographyConciliations\Tables\TopographyConciliationsTable;
use App\Modules\Topography\Models\TopographyConciliation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TopographyConciliationResource extends Resource
{
    protected static ?string $model = TopographyConciliation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?string $recordTitleAttribute = 'front_id';

    protected static ?string $slug = 'topography-conciliations';

    protected static ?int $navigationSort = 50;

    public static function form(Schema $schema): Schema
    {
        return TopographyConciliationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TopographyConciliationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTopographyConciliations::route('/'),
            'create' => CreateTopographyConciliation::route('/create'),
            'edit' => EditTopographyConciliation::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('topography.conciliations.view')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('topography.conciliations.create')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('topography.conciliations.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('topography.conciliations.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.topography.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.operations');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.topography.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.topography.plural');
    }
}
