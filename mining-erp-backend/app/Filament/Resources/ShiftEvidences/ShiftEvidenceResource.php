<?php

namespace App\Filament\Resources\ShiftEvidences;

use App\Filament\Resources\ShiftEvidences\Pages\CreateShiftEvidence;
use App\Filament\Resources\ShiftEvidences\Pages\EditShiftEvidence;
use App\Filament\Resources\ShiftEvidences\Pages\ListShiftEvidences;
use App\Filament\Resources\ShiftEvidences\Schemas\ShiftEvidenceForm;
use App\Filament\Resources\ShiftEvidences\Tables\ShiftEvidencesTable;
use App\Modules\Operations\Models\ShiftEvidence;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShiftEvidenceResource extends Resource
{
    protected static ?string $model = ShiftEvidence::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperClip;

    protected static ?string $recordTitleAttribute = 'file_name';

    protected static ?string $slug = 'shift-evidences';

    protected static ?int $navigationSort = 17;

    public static function form(Schema $schema): Schema
    {
        return ShiftEvidenceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShiftEvidencesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShiftEvidences::route('/'),
            'create' => CreateShiftEvidence::route('/create'),
            'edit' => EditShiftEvidence::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('evidences.view')
            || auth()->user()?->hasPermission('shift.capture.evidence')
            || false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('evidences.create')
            || auth()->user()?->hasPermission('shift.capture.evidence')
            || false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('evidences.update')
            || false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->hasPermission('system.admin')
            || auth()->user()?->hasPermission('evidences.delete')
            || false;
    }

    public static function getNavigationLabel(): string
    {
        return __('panel.resources.evidences.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('panel.groups.operations');
    }

    public static function getModelLabel(): string
    {
        return __('panel.resources.evidences.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('panel.resources.evidences.plural');
    }
}
