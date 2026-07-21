<?php

namespace App\Filament\Resources\ShiftSegments;

use App\Filament\Resources\ShiftSegments\Pages\CreateShiftSegment;
use App\Filament\Resources\ShiftSegments\Pages\EditShiftSegment;
use App\Filament\Resources\ShiftSegments\Pages\ListShiftSegments;
use App\Filament\Resources\ShiftSegments\Schemas\ShiftSegmentForm;
use App\Filament\Resources\ShiftSegments\Tables\ShiftSegmentsTable;
use App\Modules\Operations\Models\ShiftSegment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShiftSegmentResource extends Resource
{
    protected static ?string $model = ShiftSegment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'front_id';

    protected static ?string $slug = 'shift-segments';

    protected static ?int $navigationSort = 12;

    public static function form(Schema $schema): Schema
    {
        return ShiftSegmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShiftSegmentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShiftSegments::route('/'),
            'create' => CreateShiftSegment::route('/create'),
            'edit' => EditShiftSegment::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('shift_segments.view')
            || auth()->user()?->hasPermission('shift.capture.view')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('shift_segments.create')
            || auth()->user()?->hasPermission('shift.capture.create')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('shift_segments.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('shift_segments.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.shift_segments.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.operations');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.shift_segments.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.shift_segments.plural');
    }
}
